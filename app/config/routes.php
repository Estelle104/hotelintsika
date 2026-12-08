<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \flight\Session $session
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Controller\ClientController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use flight\net\Router;
use App\Controller\CategorieController;
use App\Controller\PlatController;
use App\Utils\UserRole;
use App\Controller\PanierController;
use App\Controller\CommandeController;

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

    // Connexion obligatoire
    $router->group('', function (Router $router) use ($app, $session) {

        $router->post('/logout', [AuthController::class, 'logout']);

        // Rôles définis par le seed, dans son ordre d'insertion.
        $router->group('/admin', function (Router $router) {
            $router->get('', function () {
                echo "Espace administrateur";
            });
        }, [new RoleMiddleware($app, [UserRole::ADMINISTRATEUR])]);

        $router->group('/gestionnaire', function (Router $router) {
            $router->get('', function () {
                echo "Espace gestionnaire";
            });
        }, [new RoleMiddleware($app, [UserRole::GESTIONNAIRE, UserRole::ADMINISTRATEUR])]);

        $router->group('/utilisateur', function (Router $router) {
            $router->get('', function () {
                echo "Espace utilisateur";
            });
        }, [new RoleMiddleware($app, [
            UserRole::VISITEUR,
            UserRole::CLIENT,
            UserRole::GESTIONNAIRE,
            UserRole::ADMINISTRATEUR,
        ])]);

        // Gestion des clients
        $router->get('/clients', [ClientController::class, 'index']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'show']);
        $router->post('/clients', [ClientController::class, 'store']);
        $router->put('/clients/@id:[0-9]+', [ClientController::class, 'update']);
        $router->delete('/clients/@id:[0-9]+', [ClientController::class, 'delete']);


        // =====================================
        // GESTION DES CATÉGORIES
        // =====================================

        $router->get('/categories', [CategorieController::class, 'index']);
        $router->get('/categories/@id:[0-9]+', [CategorieController::class, 'show']);
        $router->post('/categories', [CategorieController::class, 'store']);
        $router->put('/categories/@id:[0-9]+', [CategorieController::class, 'update']);
        $router->delete('/categories/@id:[0-9]+', [CategorieController::class, 'delete']);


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

        // =====================================
        // GESTION DU PANIER
        // =====================================

        $router->get('/panier', [PanierController::class, 'index']);

        $router->post('/panier/lignes', [PanierController::class, 'ajouter']);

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
    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
