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
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use flight\net\Router;
use App\Controller\CategorieController;
use App\Controller\PlatController;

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

        // Rôles : 1 = Visiteur, 2 = Client, 3 = Gestionnaire, 4 = Administrateur
        $router->group('/admin', function (Router $router) {
            $router->get('', function () {
                echo "Espace administrateur";
            });
        }, [
            static function (array $params = []) use ($app, $session): void {
                (new RoleMiddleware($app, $session, [4]))->before($params);
            },
        ]);

        $router->group('/gestionnaire', function (Router $router) {
            $router->get('', [HomeController::class, 'manager']);
        }, [
            static function (array $params = []) use ($app, $session): void {
                (new RoleMiddleware($app, $session, [3, 4]))->before($params);
            },
        ]);

        // Vues HTML du gestionnaire. Ces routes restent explicites pour le moment.
        $managerPageMiddleware = static function (array $params = []) use ($app, $session): void {
            (new RoleMiddleware($app, $session, [3, 4]))->before($params);
        };
        $router->get('/gestionnaire/plats', [PlatController::class, 'pageIndex'])->addMiddleware($managerPageMiddleware);
        $router->get('/gestionnaire/plats/nouveau', [PlatController::class, 'pageCreate'])->addMiddleware($managerPageMiddleware);
        $router->post('/gestionnaire/plats/nouveau', [PlatController::class, 'pageStore'])->addMiddleware($managerPageMiddleware);
        $router->get('/gestionnaire/plats/modifier/@id:[0-9]+', [PlatController::class, 'pageEdit'])->addMiddleware($managerPageMiddleware);
        $router->post('/gestionnaire/plats/modifier/@id:[0-9]+', [PlatController::class, 'pageUpdate'])->addMiddleware($managerPageMiddleware);
        $router->post('/gestionnaire/plats/supprimer/@id:[0-9]+', [PlatController::class, 'pageDelete'])->addMiddleware($managerPageMiddleware);
        $router->get('/gestionnaire/categories', [CategorieController::class, 'pageIndex'])->addMiddleware($managerPageMiddleware);
        $router->get('/gestionnaire/categories/nouvelle', [CategorieController::class, 'pageCreate'])->addMiddleware($managerPageMiddleware);
        $router->post('/gestionnaire/categories/nouvelle', [CategorieController::class, 'pageStore'])->addMiddleware($managerPageMiddleware);
        $router->get('/gestionnaire/categories/modifier/@id:[0-9]+', [CategorieController::class, 'pageEdit'])->addMiddleware($managerPageMiddleware);
        $router->post('/gestionnaire/categories/modifier/@id:[0-9]+', [CategorieController::class, 'pageUpdate'])->addMiddleware($managerPageMiddleware);
        $router->post('/gestionnaire/categories/supprimer/@id:[0-9]+', [CategorieController::class, 'pageDelete'])->addMiddleware($managerPageMiddleware);

        $router->group('/utilisateur', function (Router $router) {
            $router->get('', function () {
                echo "Espace utilisateur";
            });
        }, [
            static function (array $params = []) use ($app, $session): void {
                (new RoleMiddleware($app, $session, [2]))->before($params);
            },
        ]);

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
    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
