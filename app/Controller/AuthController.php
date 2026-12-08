<?php
declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;
use App\Utils\UserRole;

class AuthController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    // Identifiants des rôles
    private const ROLE_ADMIN = 4;
    private const ROLE_GESTIONNAIRE = 3;
    private const ROLE_UTILISATEUR = 2;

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
                $this->app->redirect('/utilisateur');
                break;

            case UserRole::ADMINISTRATEUR:
                $this->app->redirect('/admin');
                break;

            case UserRole::GESTIONNAIRE:
                $this->app->redirect('/gestionnaire');
                break;

            default:
                $this->logout();
                break;
        }
    }

    /**
     * Déconnexion
     * POST /logout
     */
    public function logout(): void
    {
        $this->session->clear();
        $this->session->commit();

        $this->app->redirect('/login');
    }

    private function renderHome(string $view): void
    {
        $this->app->render($view, [
            'baseUrl' => $this->app->get('flight.base_url'),
        ]);
    }
}
