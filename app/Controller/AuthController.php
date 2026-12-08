<?php
declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PDOException;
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

        $this->app->render('auth/login', ['erreur' => null]);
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

        $this->app->render('auth/inscription', [
            'erreur' => null
        ]);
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

        $nom = trim($data['nom'] ?? '');
        $prenom = trim($data['prenom'] ?? '');
        $email = trim($data['email'] ?? '');
        $mdp = $data['mdp'] ?? '';

        // Vérification des champs
        if ($nom === '' || $prenom === '' || $email === '' || $mdp === '') {
            $this->app->render('auth/inscription', [
                'erreur' => 'Veuillez remplir tous les champs.'
            ]);
            return;
        }

        // Vérification de l'adresse email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->app->render('auth/inscription', [
                'erreur' => 'Adresse email invalide.'
            ]);
            return;
        }

        // Vérification du mot de passe
        if (strlen($mdp) < 8) {
            $this->app->render('auth/inscription', [
                'erreur' => 'Le mot de passe doit contenir au moins 8 caractères.'
            ]);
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
                $this->app->render('auth/inscription', [
                    'erreur' => 'Cette adresse email est déjà utilisée.'
                ]);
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
            $this->app->redirect('/login');
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->app->render('auth/inscription', [
                'erreur' => 'Une erreur est survenue lors de l inscription.'
            ]);
        }
    }

    /**
     * Connexion d'un utilisateur
     * POST /login
     */
    public function login(): void
    {
        $data = $this->app->request()->data->getData();

        $email = trim($data['email'] ?? '');
        $mdp = $data['mdp'] ?? '';

        if ($email === '' || $mdp === '') {
            $this->app->render('auth/login', [
                'erreur' => 'Veuillez remplir tous les champs.'
            ]);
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
            $this->app->render('auth/login', [
                'erreur' => 'Adresse email ou mot de passe incorrect.'
            ]);
            return;
        }

        // Vérifier si le compte est actif
        if ((int) $utilisateur['actif'] !== 1) {
            $this->app->render('auth/login', [
                'erreur' => 'Votre compte est désactivé.'
            ]);
            return;
        }

        if ((int) $utilisateur['id_role'] === UserRole::CLIENT) {
            try {
                if (!$this->assurerProfilClient($utilisateur)) {
                    $this->app->render('auth/login', [
                        'erreur' => 'Votre profil client est désactivé. Contactez l’établissement.'
                    ]);
                    return;
                }
            } catch (PDOException $e) {
                $this->app->render('auth/login', [
                    'erreur' => 'Impossible de préparer votre profil client. Réessayez plus tard.'
                ]);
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
