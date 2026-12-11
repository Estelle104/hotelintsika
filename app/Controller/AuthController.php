<?php
declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PDOException;
use App\Utils\JetonCompte;
use App\Utils\Journal;
use App\Utils\UserRole;

class AuthController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /**
     * Afficher le formulaire de connexion
     * GET /login
     */
    public function showLogin(): void
    {
        if ($this->session->get('utilisateur_id')) {
            $this->home();
            return;
        }

        $this->afficherLogin();
    }

    /**
     * Affiche le formulaire de connexion avec les erreurs par champ
     * ($erreurs : champ => message) et la saisie conservee.
     * Le mot de passe n'est jamais renvoye ni repeuple.
     *
     * @param array<string,string> $erreurs
     */
    private function afficherLogin(array $erreurs = [], string $erreur = '', string $email = ''): void
    {
        $this->app->render('auth/login', [
            'erreur' => $erreur !== '' ? $erreur : null,
            'erreurs' => $erreurs,
            'email' => $email,
            'cspNonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }

    /**
     * @param array<string,string> $erreurs
     */
    private function afficherInscription(
        array $erreurs = [],
        string $erreur = '',
        string $nom = '',
        string $prenom = '',
        string $email = ''
    ): void {
        $this->app->render('auth/inscription', [
            'erreur' => $erreur !== '' ? $erreur : null,
            'erreurs' => $erreurs,
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => $email,
            'cspNonce' => (string) $this->app->get('csp_nonce'),
        ]);
    }

    private static function longueur(string $valeur): int
    {
        return function_exists('mb_strlen') ? mb_strlen($valeur) : strlen($valeur);
    }

    /**
     * Afficher le formulaire d'inscription
     * GET /inscription
     */
    public function showInscription(): void
    {
        if ($this->session->get('utilisateur_id')) {
            $this->home();
            return;
        }

        $this->afficherInscription();
    }

    /**
     * Inscription d'un utilisateur
     * POST /inscription
     */
    public function inscription(): void
    {
        if ($this->session->get('utilisateur_id')) {
            $this->home();
            return;
        }

        $data = $this->app->request()->data->getData();

        $nom = is_string($data['nom'] ?? null) ? trim($data['nom']) : '';
        $prenom = is_string($data['prenom'] ?? null) ? trim($data['prenom']) : '';
        $email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
        $mdp = is_string($data['mdp'] ?? null) ? $data['mdp'] : '';

        // Validation champ par champ (serveur au moins aussi stricte que le
        // client) : les erreurs sont affichees pres du champ concerne et la
        // saisie non sensible est conservee (jamais le mot de passe).
        /** @var array<string,string> $erreurs */
        $erreurs = [];

        if ($nom === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        } elseif (self::longueur($nom) > 100) {
            $erreurs['nom'] = 'Le nom doit contenir au plus 100 caractères.';
        }

        if ($prenom === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        } elseif (self::longueur($prenom) > 100) {
            $erreurs['prenom'] = 'Le prénom doit contenir au plus 100 caractères.';
        }

        // utilisateur.nom fait 100 caracteres en base : nom + prenom combines.
        if (
            !isset($erreurs['nom']) && !isset($erreurs['prenom'])
            && self::longueur($nom . ' ' . $prenom) > 100
        ) {
            $erreurs['nom'] = 'Nom et prénom réunis : 100 caractères maximum.';
        }

        if ($email === '') {
            $erreurs['email'] = 'Adresse email obligatoire.';
        } elseif (self::longueur($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Adresse email invalide.';
        }

        if ($mdp === '') {
            $erreurs['mdp'] = 'Le mot de passe est obligatoire.';
        } elseif (self::longueur($mdp) < 8) {
            $erreurs['mdp'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($erreurs !== []) {
            $this->afficherInscription($erreurs, '', $nom, $prenom, $email);
            return;
        }

        $nomComplet = $nom . ' ' . $prenom;

        try {
            // Vérifier si l'email existe déjà
            $stmt = $this->db->prepare(
                'SELECT id FROM utilisateur WHERE email = ?'
            );

            $stmt->execute([$email]);

            if ($stmt->fetch()) {
                $this->afficherInscription(
                    ['email' => 'Cette adresse email est déjà utilisée.'],
                    '',
                    $nom,
                    $prenom,
                    $email
                );
                return;
            }

            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $this->db->beginTransaction();

            $stmt = $this->db->prepare(
                'INSERT INTO utilisateur
                (nom, email, mot_de_passe_hash, id_role)
                VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $nomComplet,
                $email,
                $hash,
                UserRole::CLIENT
            ]);

            $idUtilisateur = (int) $this->db->lastInsertId();
            $stmt = $this->db->prepare(
                'INSERT INTO client (id_utilisateur, nom, email)
                 VALUES (?, ?, ?)'
            );
            $stmt->execute([$idUtilisateur, $nomComplet, $email]);

            $this->db->commit();

            // Vérification de l'adresse e-mail : envoi simulé (fichier de log).
            // Best effort : un échec ici ne doit pas annuler l'inscription.
            try {
                $jetons = new JetonCompte($this->db);
                $jeton = $jetons->generer($idUtilisateur, JetonCompte::TYPE_VERIFICATION_EMAIL, 48);
                $jetons->envoyerLienSimule($email, '/verifier-email?jeton=' . $jeton);
            } catch (\Throwable) {
            }

            $this->app->redirect('/login');
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->afficherInscription([], 'Une erreur est survenue lors de l inscription.', $nom, $prenom, $email);
        }
    }

    /**
     * Connexion d'un utilisateur
     * POST /login
     */
    public function login(): void
    {
        $data = $this->app->request()->data->getData();

        $email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
        $mdp = is_string($data['mdp'] ?? null) ? $data['mdp'] : '';

        /** @var array<string,string> $erreurs */
        $erreurs = [];

        if ($email === '') {
            $erreurs['email'] = 'Adresse email obligatoire.';
        } elseif (self::longueur($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs['email'] = 'Adresse email invalide.';
        }

        if ($mdp === '') {
            $erreurs['mdp'] = 'Le mot de passe est obligatoire.';
        }

        if ($erreurs !== []) {
            $this->afficherLogin($erreurs, '', $email);
            return;
        }

        // Rechercher l'utilisateur
        $stmt = $this->db->prepare(
            'SELECT id, nom, email, mot_de_passe_hash, id_role, actif
             FROM utilisateur
             WHERE email = ?'
        );

        $stmt->execute([$email]);

        $utilisateur = $stmt->fetch();

        // Vérifier les identifiants
        if (
            !$utilisateur ||
            !password_verify($mdp, $utilisateur['mot_de_passe_hash'])
        ) {
            (new Journal($this->db))->enregistrer(
                $utilisateur ? (int) $utilisateur['id'] : null,
                'connexion_echouee',
                'utilisateur',
                $utilisateur ? (int) $utilisateur['id'] : null
            );
            // Erreur volontairement rattachee au mot de passe : elle ne dit
            // pas si c'est l'email ou le mot de passe qui est en cause.
            $this->afficherLogin(
                ['mdp' => 'Adresse email ou mot de passe incorrect.'],
                '',
                $email
            );
            return;
        }

        // Vérifier si le compte est actif
        if ((int) $utilisateur['actif'] !== 1) {
            $this->afficherLogin([], 'Votre compte est désactivé.', $email);
            return;
        }

        if ((int) $utilisateur['id_role'] === UserRole::CLIENT) {
            try {
                if (!$this->assurerProfilClient($utilisateur)) {
                    $this->afficherLogin([], 'Votre profil client est désactivé. Contactez l’établissement.', $email);
                    return;
                }
            } catch (PDOException $e) {
                $this->afficherLogin([], 'Impossible de préparer votre profil client. Réessayez plus tard.', $email);
                return;
            }
        }

        // Régénérer la session
        $this->session->regenerate();

        // Enregistrer les informations de session
        $this->session->set('utilisateur_id', (int) $utilisateur['id']);
        $this->session->set('utilisateur_nom', $utilisateur['nom']);
        $this->session->set('utilisateur_role', (int) $utilisateur['id_role']);

        $this->session->commit();

        (new Journal($this->db))->enregistrer(
            (int) $utilisateur['id'],
            'connexion_reussie',
            'utilisateur',
            (int) $utilisateur['id']
        );

        // Redirection selon le rôle
        $this->home();
    }

    /**
     * Les anciens comptes clients peuvent ne pas encore avoir de profil client.
     *
     * @param array<string, mixed> $utilisateur
     */
    private function assurerProfilClient(array $utilisateur): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id, supprime_le FROM client WHERE id_utilisateur = ?'
        );
        $stmt->execute([(int) $utilisateur['id']]);
        $profil = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($profil) {
            return $profil['supprime_le'] === null;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO client (id_utilisateur, nom, email) VALUES (?, ?, ?)'
        );
        $stmt->execute([
            (int) $utilisateur['id'],
            (string) $utilisateur['nom'],
            (string) $utilisateur['email'],
        ]);

        return true;
    }

    /**
     * Redirection selon le rôle
     */
    public function home(): void
    {
        $idUtilisateur = $this->session->get('utilisateur_id');

        if (!$idUtilisateur) {
            $this->app->redirect('/login');
            return;
        }

        $roleId = (int) $this->session->get('utilisateur_role');

        switch ($roleId) {
            case UserRole::VISITEUR:
                $this->app->redirect('/accueil/visiteur');
                break;

            case UserRole::CLIENT:
                $this->app->redirect('/accueil/client');
                break;

            case UserRole::ADMINISTRATEUR:
                $this->app->redirect('/accueil/administrateur');
                break;

            case UserRole::GESTIONNAIRE:
                $this->app->redirect('/accueil/gestionnaire');
                break;

            default:
                $this->terminerSession();
                $this->app->redirect('/login');
                break;
        }
    }

    /**
     * GET /mot-de-passe-oublie
     */
    public function showMotDePasseOublie(): void
    {
        $this->app->render('auth/mot-de-passe-oublie', ['message' => null]);
    }

    /**
     * POST /mot-de-passe-oublie
     * Le message affiché est identique que le compte existe ou non,
     * pour ne pas révéler quelles adresses sont enregistrées.
     */
    public function demanderMotDePasseOublie(): void
    {
        $message = 'Si un compte existe avec cette adresse, un lien de réinitialisation vient d’être envoyé (envoi simulé : voir app/log/liens-envoyes.log).';
        $data = $this->app->request()->data->getData();
        $email = trim((string) ($data['email'] ?? ''));

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $this->db->prepare(
                'SELECT id, actif FROM utilisateur WHERE email = ?'
            );
            $stmt->execute([$email]);
            $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($utilisateur) && (int) $utilisateur['actif'] === 1) {
                $jetons = new JetonCompte($this->db);
                $idUtilisateur = (int) $utilisateur['id'];

                // Limite : 3 demandes par heure et par compte.
                if ($jetons->compterRecents($idUtilisateur, JetonCompte::TYPE_REINITIALISATION, 1) < 3) {
                    $jeton = $jetons->generer($idUtilisateur, JetonCompte::TYPE_REINITIALISATION, 1);
                    $jetons->envoyerLienSimule($email, '/reinitialiser-mot-de-passe?jeton=' . $jeton);
                }
            }
        }

        $this->app->render('auth/mot-de-passe-oublie', ['message' => $message]);
    }

    /**
     * GET /reinitialiser-mot-de-passe?jeton=…
     */
    public function showReinitialiser(): void
    {
        $jetonValue = $this->app->request()->query->jeton ?? null;
        $jeton = is_string($jetonValue) ? $jetonValue : '';
        $valide = (new JetonCompte($this->db))
            ->trouverValide($jeton, JetonCompte::TYPE_REINITIALISATION) !== null;

        $this->app->render('auth/reinitialiser', [
            'jeton' => $jeton,
            'jetonValide' => $valide,
            'erreur' => $valide ? null : 'Ce lien est invalide ou a expiré. Refaites une demande de réinitialisation.',
        ]);
    }

    /**
     * POST /reinitialiser-mot-de-passe
     */
    public function reinitialiser(): void
    {
        $data = $this->app->request()->data->getData();
        $jeton = trim((string) ($data['jeton'] ?? ''));
        $mdp = (string) ($data['mdp'] ?? '');
        $confirmation = (string) ($data['confirmation'] ?? '');

        $jetons = new JetonCompte($this->db);
        $jetonTrouve = $jetons->trouverValide($jeton, JetonCompte::TYPE_REINITIALISATION);

        if ($jetonTrouve === null) {
            $this->app->render('auth/reinitialiser', [
                'jeton' => $jeton,
                'jetonValide' => false,
                'erreur' => 'Ce lien est invalide ou a expiré. Refaites une demande de réinitialisation.',
            ]);
            return;
        }

        if (strlen($mdp) < 8 || $mdp !== $confirmation) {
            $this->app->render('auth/reinitialiser', [
                'jeton' => $jeton,
                'jetonValide' => true,
                'erreur' => 'Le mot de passe doit contenir au moins 8 caractères et être identique dans les deux champs.',
            ]);
            return;
        }

        $idUtilisateur = $jetonTrouve['id_utilisateur'];
        $stmt = $this->db->prepare(
            'UPDATE utilisateur SET mot_de_passe_hash = ? WHERE id = ?'
        );
        $stmt->execute([password_hash($mdp, PASSWORD_DEFAULT), $idUtilisateur]);

        // Usage unique : ce jeton et les autres jetons de réinitialisation sont invalidés.
        $jetons->marquerUtilise($jetonTrouve['id']);
        $jetons->invaliderAutres($idUtilisateur, JetonCompte::TYPE_REINITIALISATION, $jetonTrouve['id']);

        (new Journal($this->db))->enregistrer(
            $idUtilisateur,
            'mot_de_passe_reinitialise',
            'utilisateur',
            $idUtilisateur
        );

        $this->app->redirect('/login');
    }

    private function verifierJetonCsrfDeconnexion(): bool
    {
        $submittedToken = $this->app->request()->data->csrf_token ?? null;

        if (!is_string($submittedToken) || $submittedToken === '') {
            return false;
        }

        foreach (['auth_csrf_token', 'catalogue_csrf_token', 'commande_csrf_token'] as $key) {
            $expectedToken = $this->session->get($key);

            if (
                is_string($expectedToken)
                && $expectedToken !== ''
                && hash_equals($expectedToken, $submittedToken)
            ) {
                return true;
            }
        }

        return false;
    }

    private function terminerSession(): void
    {
        $this->session->clear();
        $this->session->commit();
    }

    /**
     * Déconnexion
     * POST /logout
     */
    public function logout(): void
    {
        if (!$this->verifierJetonCsrfDeconnexion()) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return;
        }

        $this->terminerSession();
        $this->app->redirect('/login');
    }
}
