<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\JetonCompte;
use App\Utils\Journal;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;

/**
 * Profil et paramètres de l'utilisateur connecté (cahier 4.18).
 *
 * Règles retenues :
 * - un changement d'adresse e-mail passe par `email_en_attente` : l'ancienne
 *   adresse reste active tant que la nouvelle n'est pas confirmée ;
 * - l'accès n'est pas bloqué tant que l'e-mail n'est pas vérifié (un bandeau
 *   sur cette page invite à vérifier) : choix adapté à une gargote où la
 *   commande rapide prime ; la vérification reste exigée pour changer d'adresse.
 */
class CompteController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /** GET /mon-compte */
    public function showProfil(): void
    {
        $idUtilisateur = $this->utilisateurConnecte();
        if ($idUtilisateur === null) {
            return;
        }

        $this->afficherProfil($idUtilisateur);
    }

    /** POST /mon-compte/informations */
    public function modifierInformations(): void
    {
        $idUtilisateur = $this->utilisateurConnecte();
        if ($idUtilisateur === null || !$this->verifierJetonCsrf()) {
            return;
        }

        $utilisateur = $this->chargerUtilisateur($idUtilisateur);
        if ($utilisateur === null) {
            $this->afficherProfil($idUtilisateur, '', 'Compte introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $nom = trim((string) ($data->nom ?? ''));
        $email = trim((string) ($data->email ?? ''));

        if ($nom === '' || strlen($nom) > 100) {
            $this->afficherProfil($idUtilisateur, '', 'Le nom est obligatoire (100 caractères maximum).');
            return;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->afficherProfil($idUtilisateur, '', 'Adresse e-mail invalide.');
            return;
        }

        $stmt = $this->db->prepare('UPDATE utilisateur SET nom = ? WHERE id = ?');
        $stmt->execute([$nom, $idUtilisateur]);
        $this->session->set('utilisateur_nom', $nom);

        // Synchroniser le profil client lié, s'il existe.
        $stmt = $this->db->prepare(
            'UPDATE client SET nom = ? WHERE id_utilisateur = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$nom, $idUtilisateur]);

        $message = 'Informations enregistrées.';

        if ($email !== (string) $utilisateur['email']) {
            $check = $this->db->prepare(
                'SELECT id FROM utilisateur WHERE email = ? AND id <> ?'
            );
            $check->execute([$email, $idUtilisateur]);

            if ($check->fetch()) {
                $this->afficherProfil($idUtilisateur, '', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
                return;
            }

            // L'ancienne adresse est conservée jusqu'à la confirmation de la nouvelle.
            $stmt = $this->db->prepare(
                'UPDATE utilisateur SET email_en_attente = ? WHERE id = ?'
            );
            $stmt->execute([$email, $idUtilisateur]);

            $jetons = new JetonCompte($this->db);
            $jeton = $jetons->generer($idUtilisateur, JetonCompte::TYPE_VERIFICATION_EMAIL, 48);
            $jetons->envoyerLienSimule($email, '/verifier-email?jeton=' . $jeton);

            (new Journal($this->db))->enregistrer(
                $idUtilisateur,
                'email_modification_demandee',
                'utilisateur',
                $idUtilisateur
            );

            $message = 'Nom enregistré. Un lien de confirmation a été envoyé à la nouvelle adresse : '
                . 'votre adresse actuelle reste active jusqu’à confirmation (envoi simulé : app/log/liens-envoyes.log).';
        }

        $this->afficherProfil($idUtilisateur, $message);
    }

    /** POST /mon-compte/mot-de-passe */
    public function modifierMotDePasse(): void
    {
        $idUtilisateur = $this->utilisateurConnecte();
        if ($idUtilisateur === null || !$this->verifierJetonCsrf()) {
            return;
        }

        $utilisateur = $this->chargerUtilisateur($idUtilisateur);
        if ($utilisateur === null) {
            $this->afficherProfil($idUtilisateur, '', 'Compte introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $ancien = (string) ($data->ancien_mdp ?? '');
        $nouveau = (string) ($data->nouveau_mdp ?? '');
        $confirmation = (string) ($data->confirmation ?? '');

        if (!password_verify($ancien, (string) $utilisateur['mot_de_passe_hash'])) {
            $this->afficherProfil($idUtilisateur, '', 'L’ancien mot de passe est incorrect.');
            return;
        }

        if (strlen($nouveau) < 8 || $nouveau !== $confirmation) {
            $this->afficherProfil($idUtilisateur, '', 'Le nouveau mot de passe doit contenir au moins 8 caractères et être identique dans les deux champs.');
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id = ?'
        );
        $stmt->execute([password_hash($nouveau, PASSWORD_DEFAULT), $idUtilisateur]);

        (new Journal($this->db))->enregistrer(
            $idUtilisateur,
            'mot_de_passe_modifie',
            'utilisateur',
            $idUtilisateur
        );

        $this->afficherProfil($idUtilisateur, 'Mot de passe modifié.');
    }

    /** POST /mon-compte/preferences */
    public function modifierPreferences(): void
    {
        $idUtilisateur = $this->utilisateurConnecte();
        if ($idUtilisateur === null || !$this->verifierJetonCsrf()) {
            return;
        }

        $data = $this->app->request()->data;
        $langue = (string) ($data->langue ?? 'fr');
        $langue = in_array($langue, ['fr', 'en'], true) ? $langue : 'fr';
        $notifications = isset($data->notifications) && (string) $data->notifications === '1' ? 1 : 0;

        $stmt = $this->db->prepare(
            'INSERT INTO preference_utilisateur (id_utilisateur, langue, notifications, maj_le)
             VALUES (?, ?, ?, CURRENT_TIMESTAMP)
             ON CONFLICT(id_utilisateur) DO UPDATE SET
                 langue = excluded.langue,
                 notifications = excluded.notifications,
                 maj_le = CURRENT_TIMESTAMP'
        );
        $stmt->execute([$idUtilisateur, $langue, $notifications]);

        $this->afficherProfil($idUtilisateur, 'Préférences enregistrées.');
    }

    /** POST /mon-compte/renvoyer-verification */
    public function renvoyerVerification(): void
    {
        $idUtilisateur = $this->utilisateurConnecte();
        if ($idUtilisateur === null || !$this->verifierJetonCsrf()) {
            return;
        }

        $utilisateur = $this->chargerUtilisateur($idUtilisateur);
        if ($utilisateur === null) {
            $this->afficherProfil($idUtilisateur, '', 'Compte introuvable.');
            return;
        }

        if (($utilisateur['email_verified_at'] ?? null) !== null && ($utilisateur['email_en_attente'] ?? null) === null) {
            $this->afficherProfil($idUtilisateur, 'Votre adresse e-mail est déjà vérifiée.');
            return;
        }

        $destination = (string) ($utilisateur['email_en_attente'] ?? $utilisateur['email']);
        $jetons = new JetonCompte($this->db);

        if ($jetons->compterRecents($idUtilisateur, JetonCompte::TYPE_VERIFICATION_EMAIL, 1) >= 3) {
            $this->afficherProfil($idUtilisateur, '', 'Trop de demandes récentes : réessayez dans une heure.');
            return;
        }

        $jeton = $jetons->generer($idUtilisateur, JetonCompte::TYPE_VERIFICATION_EMAIL, 48);
        $jetons->envoyerLienSimule($destination, '/verifier-email?jeton=' . $jeton);

        (new Journal($this->db))->enregistrer(
            $idUtilisateur,
            'verification_email_renvoyee',
            'utilisateur',
            $idUtilisateur
        );

        $this->afficherProfil($idUtilisateur, 'Lien de vérification renvoyé (envoi simulé : app/log/liens-envoyes.log).');
    }

    /** GET /verifier-email?jeton=… (public, le jeton fait foi) */
    public function verifierEmail(): void
    {
        $jetonValue = $this->app->request()->query->jeton ?? null;
        $jeton = is_string($jetonValue) ? $jetonValue : '';

        $jetons = new JetonCompte($this->db);
        $jetonTrouve = $jetons->trouverValide($jeton, JetonCompte::TYPE_VERIFICATION_EMAIL);

        if ($jetonTrouve === null) {
            $this->afficherMessage('Vérification impossible', 'Ce lien est invalide ou a expiré. Connectez-vous puis demandez un nouveau lien depuis votre profil.');
            return;
        }

        $idUtilisateur = $jetonTrouve['id_utilisateur'];
        $utilisateur = $this->chargerUtilisateur($idUtilisateur);

        if ($utilisateur === null) {
            $this->afficherMessage('Vérification impossible', 'Compte introuvable.');
            return;
        }

        $maintenant = gmdate('Y-m-d H:i:s');
        $nouvelleAdresse = $utilisateur['email_en_attente'] ?? null;

        if (is_string($nouvelleAdresse) && $nouvelleAdresse !== '') {
            $check = $this->db->prepare(
                'SELECT id FROM utilisateur WHERE email = ? AND id <> ?'
            );
            $check->execute([$nouvelleAdresse, $idUtilisateur]);

            if ($check->fetch()) {
                $this->afficherMessage('Vérification impossible', 'Cette adresse est déjà utilisée par un autre compte.');
                return;
            }

            $stmt = $this->db->prepare(
                'UPDATE utilisateur
                 SET email = ?, email_en_attente = NULL, email_verified_at = ?
                 WHERE id = ?'
            );
            $stmt->execute([$nouvelleAdresse, $maintenant, $idUtilisateur]);

            $stmt = $this->db->prepare(
                'UPDATE client SET email = ? WHERE id_utilisateur = ? AND supprime_le IS NULL'
            );
            $stmt->execute([$nouvelleAdresse, $idUtilisateur]);
        } else {
            $stmt = $this->db->prepare(
                'UPDATE utilisateur SET email_verified_at = ? WHERE id = ?'
            );
            $stmt->execute([$maintenant, $idUtilisateur]);
        }

        $jetons->marquerUtilise($jetonTrouve['id']);
        $jetons->invaliderAutres($idUtilisateur, JetonCompte::TYPE_VERIFICATION_EMAIL, $jetonTrouve['id']);

        (new Journal($this->db))->enregistrer(
            $idUtilisateur,
            'email_verifie',
            'utilisateur',
            $idUtilisateur
        );

        $this->afficherMessage('Adresse e-mail vérifiée', 'Merci ! Votre adresse e-mail est maintenant confirmée. Vous pouvez vous connecter.');
    }

    private function utilisateurConnecte(): ?int
    {
        $id = $this->session->get('utilisateur_id');

        if (!is_numeric($id) || (int) $id <= 0) {
            $this->app->redirect('/login');
            return null;
        }

        return (int) $id;
    }

    /** @return array<string, mixed>|null */
    private function chargerUtilisateur(int $idUtilisateur): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom, email, mot_de_passe_hash, email_verified_at, email_en_attente
             FROM utilisateur WHERE id = ?'
        );
        $stmt->execute([$idUtilisateur]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($utilisateur) ? $utilisateur : null;
    }

    /** @return array{langue:string,notifications:int} */
    private function chargerPreferences(int $idUtilisateur): array
    {
        $preference = ['langue' => 'fr', 'notifications' => 1];

        try {
            $stmt = $this->db->prepare(
                'SELECT langue, notifications FROM preference_utilisateur WHERE id_utilisateur = ?'
            );
            $stmt->execute([$idUtilisateur]);
            $ligne = $stmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($ligne)) {
                $preference['langue'] = in_array((string) $ligne['langue'], ['fr', 'en'], true)
                    ? (string) $ligne['langue']
                    : 'fr';
                $preference['notifications'] = (int) $ligne['notifications'];
            }
        } catch (\Throwable) {
            // Préférences par défaut si la table n'existe pas encore.
        }

        return $preference;
    }

    private function afficherProfil(int $idUtilisateur, string $message = '', string $erreur = ''): void
    {
        $utilisateur = $this->chargerUtilisateur($idUtilisateur);
        if ($utilisateur === null) {
            $this->app->halt(404, 'Compte introuvable.');
            return;
        }

        $preference = $this->chargerPreferences($idUtilisateur);
        $roleId = (int) $this->session->get('utilisateur_role');

        $this->app->render('compte/mon-compte', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'utilisateur' => $utilisateur,
            'preference' => $preference,
            'libelles' => $this->libelles($preference['langue']),
            'message' => $message,
            'erreur' => $erreur,
            'retourUrl' => $this->app->get('flight.base_url') . $this->accueilPourRole($roleId),
        ]);
    }

    private function afficherMessage(string $titre, string $texte): void
    {
        $this->app->render('auth/message', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'titre' => $titre,
            'texte' => $texte,
        ]);
    }

    private function accueilPourRole(int $roleId): string
    {
        return match ($roleId) {
            UserRole::CLIENT => 'accueil/client',
            UserRole::GESTIONNAIRE => 'accueil/gestionnaire',
            UserRole::ADMINISTRATEUR => 'accueil/administrateur',
            default => 'accueil/visiteur',
        };
    }

    private function obtenirJetonCsrf(): string
    {
        $token = $this->session->get('compte_csrf_token');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('compte_csrf_token', $token);
        }

        return $token;
    }

    private function verifierJetonCsrf(): bool
    {
        $submittedToken = $this->app->request()->data->csrf_token ?? null;
        $expectedToken = $this->session->get('compte_csrf_token');

        if (
            !is_string($submittedToken)
            || !is_string($expectedToken)
            || $expectedToken === ''
            || !hash_equals($expectedToken, $submittedToken)
        ) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return false;
        }

        return true;
    }

    /** @return array<string,string> */
    private function libelles(string $langue): array
    {
        if ($langue === 'en') {
            return [
                'titre' => 'My profile',
                'sousTitre' => 'Your account information and preferences',
                'informations' => 'Personal information',
                'nom' => 'Full name',
                'email' => 'Email address',
                'emailVerifie' => 'Email verified ✓',
                'emailNonVerifie' => '⚠ Email not verified yet — use “Resend verification link”.',
                'emailEnAttente' => 'Pending new address: ',
                'ancienMdp' => 'Current password',
                'nouveauMdp' => 'New password (8 characters minimum)',
                'confirmation' => 'Confirm the new password',
                'motDePasse' => 'Change password',
                'preferences' => 'Preferences',
                'langue' => 'Language',
                'notifications' => 'Enable notifications',
                'renvoyer' => 'Resend verification link',
                'enregistrer' => 'Save',
                'retour' => 'Back to my home page',
            ];
        }

        return [
            'titre' => 'Mon profil',
            'sousTitre' => 'Vos informations de compte et préférences',
            'informations' => 'Informations personnelles',
            'nom' => 'Nom complet',
            'email' => 'Adresse e-mail',
            'emailVerifie' => 'Adresse e-mail vérifiée ✓',
            'emailNonVerifie' => '⚠ Adresse e-mail pas encore vérifiée — utilisez « Renvoyer le lien de vérification ».',
            'emailEnAttente' => 'Nouvelle adresse en attente de confirmation : ',
            'ancienMdp' => 'Ancien mot de passe',
            'nouveauMdp' => 'Nouveau mot de passe (8 caractères minimum)',
            'confirmation' => 'Confirmer le nouveau mot de passe',
            'motDePasse' => 'Changer le mot de passe',
            'preferences' => 'Préférences',
            'langue' => 'Langue',
            'notifications' => 'Activer les notifications',
            'renvoyer' => 'Renvoyer le lien de vérification',
            'enregistrer' => 'Enregistrer',
            'retour' => 'Retour à mon accueil',
        ];
    }
}
