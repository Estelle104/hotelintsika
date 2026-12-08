<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {

    // Page d'accueil
    $router->get('/', [HomeController::class, 'index']);

    // Authentification
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);

    // Inscription
    $router->get('/inscription', [AuthController::class, 'showInscription']);
    $router->post('/inscription', [AuthController::class, 'inscription']);

    // Déconnexion
    $router->post('/logout', [AuthController::class, 'logout']);

}, [SecurityHeadersMiddleware::class]);