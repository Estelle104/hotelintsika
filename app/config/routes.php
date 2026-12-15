<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \flight\Session $session
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Controller\ClientController;
use App\Controller\CategorieController;
use App\Controller\PlatController;
use App\Controller\CommandeController;
use App\Controller\CaisseController;
use App\Controller\PaiementController;
use App\Controller\ModeLivraisonController;
use App\Controller\PanierController;
use App\Controller\ProfileController;
use App\Controller\UtilisateurController;
use App\Controller\CompteController;
use App\Controller\AdminJournalController;
use App\Controller\CorbeilleController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\UserRole;
use flight\net\Router;

$router->group('', function (Router $router) use ($app, $session) {

    // Page d'accueil
    $router->get('/', [AuthController::class, 'showLogin']);
    $router->get('/accueil/visiteur', [HomeController::class, 'index']);
    $router->get('/accueil/client', [HomeController::class, 'client']);
    $router->get('/accueil/gestionnaire', [HomeController::class, 'manager']);
    $router->get('/accueil/administrateur', [HomeController::class, 'administrator']);

    // Authentification et inscription
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/inscription', [AuthController::class, 'showInscription']);
    $router->post('/inscription', [AuthController::class, 'inscription']);
    $router->get('/mot-de-passe-oublie', [AuthController::class, 'showMotDePasseOublie']);
    $router->post('/mot-de-passe-oublie', [AuthController::class, 'demanderMotDePasseOublie']);
    $router->get('/reinitialiser-mot-de-passe', [AuthController::class, 'showReinitialiser']);
    $router->post('/reinitialiser-mot-de-passe', [AuthController::class, 'reinitialiser']);
    $router->get('/verifier-email', [CompteController::class, 'verifierEmail']);

    // Connexion obligatoire
    $router->group('', function (Router $router) use ($app, $session) {

        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/profil', [ProfileController::class, 'show']);
        $router->post('/profil', [ProfileController::class, 'update']);
        $router->post('/profil/mot-de-passe', [ProfileController::class, 'updatePassword']);
        // Préférences (langue/notifications) et vérification de l'adresse e-mail.
        $router->get('/mon-compte', [CompteController::class, 'showProfil']);
        $router->post('/mon-compte/informations', [CompteController::class, 'modifierInformations']);
        $router->post('/mon-compte/mot-de-passe', [CompteController::class, 'modifierMotDePasse']);
        $router->post('/mon-compte/preferences', [CompteController::class, 'modifierPreferences']);
        $router->post('/mon-compte/renvoyer-verification', [CompteController::class, 'renvoyerVerification']);

        // Rôles définis par le seed, dans son ordre d'insertion.
        $adminRoleMiddleware = new RoleMiddleware($app, $session, [UserRole::ADMINISTRATEUR]);
        /** @param array<string, mixed> $params */
        $adminRoleGuard = static function (array $params = []) use ($adminRoleMiddleware): void {
            $adminRoleMiddleware->before($params);
        };

        $managerRoleMiddleware = new RoleMiddleware(
            $app,
            $session,
            [UserRole::GESTIONNAIRE, UserRole::ADMINISTRATEUR]
        );
        /** @param array<string, mixed> $params */
        $managerRoleGuard = static function (array $params = []) use ($managerRoleMiddleware): void {
            $managerRoleMiddleware->before($params);
        };

        $userRoleMiddleware = new RoleMiddleware($app, $session, [
            UserRole::VISITEUR,
            UserRole::CLIENT,
            UserRole::GESTIONNAIRE,
            UserRole::ADMINISTRATEUR,
        ]);
        /** @param array<string, mixed> $params */
        $userRoleGuard = static function (array $params = []) use ($userRoleMiddleware): void {
            $userRoleMiddleware->before($params);
        };

        $router->group('/admin', function (Router $router) {
            $router->get('', function () {
                echo "Espace administrateur";
            });
        }, [$adminRoleGuard]);
        $router->get('/admin/journal', [AdminJournalController::class, 'index'])->addMiddleware($adminRoleGuard);
        $router->get('/admin/corbeille', [CorbeilleController::class, 'index'])->addMiddleware($adminRoleGuard);
        $router->post('/admin/corbeille/restaurer', [CorbeilleController::class, 'restaurer'])->addMiddleware($adminRoleGuard);
        $router->post('/admin/corbeille/supprimer-definitif', [CorbeilleController::class, 'supprimerDefinitif'])->addMiddleware($adminRoleGuard);
        $router->get('/admin/utilisateurs', [UtilisateurController::class, 'index'])->addMiddleware($adminRoleGuard);
        $router->post('/admin/utilisateurs/@id:[0-9]+/role', [UtilisateurController::class, 'changerRole'])->addMiddleware($adminRoleGuard);
        $router->post('/admin/utilisateurs/@id:[0-9]+/actif', [UtilisateurController::class, 'basculerActif'])->addMiddleware($adminRoleGuard);

        $router->group('/gestionnaire', function (Router $router) {
            $router->get('', function () {
                echo "Espace gestionnaire";
            });
        }, [$managerRoleGuard]);

        // Pages du gestionnaire, déclarées explicitement.
        $router->get('/gestionnaire/plats', [PlatController::class, 'pageIndex'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/plats/nouveau', [PlatController::class, 'pageCreate'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/plats/nouveau', [PlatController::class, 'pageStore'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/plats/modifier/@id:[0-9]+', [PlatController::class, 'pageEdit'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/plats/modifier/@id:[0-9]+', [PlatController::class, 'pageUpdate'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/plats/supprimer/@id:[0-9]+', [PlatController::class, 'pageDelete'])->addMiddleware($managerRoleGuard);
        // Suppression definitive : administrateur uniquement (garde + controleur).
        $router->post('/gestionnaire/plats/supprimer-definitivement/@id:[0-9]+', [PlatController::class, 'pageDeleteDefinitive'])->addMiddleware($adminRoleGuard);
        $router->get('/gestionnaire/categories', [CategorieController::class, 'pageIndex'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/clients', [ClientController::class, 'pageIndex'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/categories/nouvelle', [CategorieController::class, 'pageCreate'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/categories/nouvelle', [CategorieController::class, 'pageStore'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/categories/modifier/@id:[0-9]+', [CategorieController::class, 'pageEdit'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/categories/modifier/@id:[0-9]+', [CategorieController::class, 'pageUpdate'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/categories/supprimer/@id:[0-9]+', [CategorieController::class, 'pageDelete'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/categories/supprimer-definitivement/@id:[0-9]+', [CategorieController::class, 'pageDeleteDefinitive'])->addMiddleware($adminRoleGuard);
        $router->get('/gestionnaire/commandes', [CommandeController::class, 'pageManagerIndex'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/commandes/@id:[0-9]+', [CommandeController::class, 'pageShow'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/commandes/supprimer/@id:[0-9]+', [CommandeController::class, 'pageDelete'])->addMiddleware($managerRoleGuard);
        $router->post('/gestionnaire/commandes/supprimer-definitivement/@id:[0-9]+', [CommandeController::class, 'pageDeleteDefinitive'])->addMiddleware($adminRoleGuard);
        $router->get('/gestionnaire/paiements', [PaiementController::class, 'pageIndex'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/caisses', [CaisseController::class, 'pageIndex'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/caisses/@id:[0-9]+/mouvements', [CaisseController::class, 'pageMouvements'])->addMiddleware($managerRoleGuard);
        $router->get('/gestionnaire/modes-livraison', [ModeLivraisonController::class, 'pageIndex'])->addMiddleware($managerRoleGuard);

        $clientRoleMiddleware = new RoleMiddleware($app, $session, [UserRole::CLIENT]);
        /** @param array<string, mixed> $params */
        $clientRoleGuard = static function (array $params = []) use ($clientRoleMiddleware): void {
            $clientRoleMiddleware->before($params);
        };
        $router->get('/client/menu', [PanierController::class, 'pageMenu'])->addMiddleware($clientRoleGuard);
        $router->get('/client/panier', [PanierController::class, 'pagePanier'])->addMiddleware($clientRoleGuard);
        $router->get('/client/commandes', [CommandeController::class, 'pageClientIndex'])->addMiddleware($clientRoleGuard);
        $router->get('/client/commandes/@id:[0-9]+', [CommandeController::class, 'pageShow'])->addMiddleware($clientRoleGuard);

        $router->group('/utilisateur', function (Router $router) {
            $router->get('', function () {
                echo "Espace utilisateur";
            });
        }, [$userRoleGuard]);

        // Gestion des clients
        $router->get('/clients', [ClientController::class, 'index']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'show']);
        $router->post('/clients', [ClientController::class, 'store']);
        $router->put('/clients/@id:[0-9]+', [ClientController::class, 'update']);
        $router->delete('/clients/@id:[0-9]+', [ClientController::class, 'delete']);
        $router->delete('/clients/@id:[0-9]+/definitif', [ClientController::class, 'deleteDefinitive']);


        // =====================================
        // GESTION DES CATÉGORIES
        // =====================================

        $router->get('/categories', [CategorieController::class, 'index']);
        $router->get('/categories/@id:[0-9]+', [CategorieController::class, 'show']);
        $router->post('/categories', [CategorieController::class, 'store']);
        $router->put('/categories/@id:[0-9]+', [CategorieController::class, 'update']);
        $router->delete('/categories/@id:[0-9]+', [CategorieController::class, 'delete']);
        $router->delete('/categories/@id:[0-9]+/definitif', [CategorieController::class, 'deleteDefinitive']);


        // =====================================
        // GESTION DES PLATS
        // =====================================

        $router->get('/plats', [PlatController::class, 'index']);
        $router->get('/plats/@id:[0-9]+', [PlatController::class, 'show']);
        $router->post('/plats', [PlatController::class, 'store']);
        $router->put('/plats/@id:[0-9]+', [PlatController::class, 'update']);
        $router->post('/plats/@id:[0-9]+/photo', [PlatController::class, 'updatePhoto']);
        $router->put('/plats/@id:[0-9]+/disponibilite', [PlatController::class, 'updateDisponibilite']);
        $router->delete('/plats/@id:[0-9]+', [PlatController::class, 'delete']);
        $router->delete('/plats/@id:[0-9]+/definitif', [PlatController::class, 'deleteDefinitive']);

        // =====================================
        // GESTION DU PANIER
        // =====================================

        $router->get('/panier', [PanierController::class, 'index']);

        $router->post('/panier/lignes', [PanierController::class, 'ajouter']);

        // HTML forms submit POST; the client uses this route for quantity updates.
        $router->post('/panier/lignes/@idPlat:[0-9]+', [PanierController::class, 'modifier']);

        $router->put('/panier/lignes/@idPlat:[0-9]+', [PanierController::class, 'modifier']);

        $router->delete('/panier/lignes/@idPlat:[0-9]+', [PanierController::class, 'retirer']);

        $router->delete('/panier', [PanierController::class, 'vider']);


        // =====================================
        // GESTION DES COMMANDES
        // =====================================

        $router->post('/commandes', [CommandeController::class, 'creer']);

        $router->get('/commandes', [CommandeController::class, 'index']);

        $router->get('/commandes/@id:[0-9]+', [CommandeController::class, 'show']);

        $router->put('/commandes/@id:[0-9]+/statut', [CommandeController::class, 'changerStatut']);

        $router->get('/commandes/@id:[0-9]+/historique', [CommandeController::class, 'historique']);

        // Suppression logique d'une commande (proprietaire ou gestionnaire),
        // puis definitive reservee a l'administrateur (controleur).
        $router->delete('/commandes/@id:[0-9]+', [CommandeController::class, 'supprimer']);
        $router->delete('/commandes/@id:[0-9]+/definitif', [CommandeController::class, 'supprimerDefinitivement']);

        // =====================================
        // PAIEMENTS
        // =====================================

        $router->get('/paiements', [PaiementController::class, 'index']);
        $router->get('/paiements/@id:[0-9]+', [PaiementController::class, 'show']);
        $router->post('/paiements', [PaiementController::class, 'store']);

        // =====================================
        // CAISSES ET MOUVEMENTS
        // =====================================

        $router->get('/caisses', [CaisseController::class, 'index']);
        $router->post('/caisses', [CaisseController::class, 'store']);
        $router->get('/caisses/@id:[0-9]+/mouvements', [CaisseController::class, 'mouvements']);
        $router->post('/caisses/@id:[0-9]+/mouvements', [CaisseController::class, 'enregistrerMouvement']);
        $router->get('/caisses/@id:[0-9]+', [CaisseController::class, 'show']);

        // =====================================
        // MODES DE LIVRAISON
        // =====================================

        $router->get('/modes-livraison', [ModeLivraisonController::class, 'index']);
        $router->post('/modes-livraison', [ModeLivraisonController::class, 'store']);
        $router->put('/modes-livraison/@id:[0-9]+', [ModeLivraisonController::class, 'update']);
        $router->delete('/modes-livraison/@id:[0-9]+', [ModeLivraisonController::class, 'delete']);
    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
