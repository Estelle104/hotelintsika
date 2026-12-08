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

        // Rôles : 1 = Client, 2 = Gestionnaire, 3 = Administrateur
        $router->group('/admin', function (Router $router) {
            $router->get('', function () {
                echo "Espace administrateur";
            });
        }, [
            static function (array $params = []) use ($app, $session): void {
                (new RoleMiddleware($app, $session, [3]))->before($params);
            },
        ]);

        $router->group('/gestionnaire', function (Router $router) {
            $router->get('', function () {
                echo "Espace gestionnaire";
            });
        }, [
            static function (array $params = []) use ($app, $session): void {
                (new RoleMiddleware($app, $session, [2, 3]))->before($params);
            },
        ]);

        $router->group('/utilisateur', function (Router $router) {
            $router->get('', function () {
                echo "Espace utilisateur";
            });
        }, [
            static function (array $params = []) use ($app, $session): void {
                (new RoleMiddleware($app, $session, [1, 2, 3]))->before($params);
            },
        ]);

        // Gestion des clients
        $router->get('/clients', [ClientController::class, 'index']);
        $router->get('/clients/@id:[0-9]+', [ClientController::class, 'show']);
        $router->post('/clients', [ClientController::class, 'store']);
        $router->put('/clients/@id:[0-9]+', [ClientController::class, 'update']);
        $router->delete('/clients/@id:[0-9]+', [ClientController::class, 'delete']);
    }, [AuthMiddleware::class]);
}, [SecurityHeadersMiddleware::class]);
