<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;

class AuthMiddleware
{
    private Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        $session = $this->app->session();

        // Vérifier si l'utilisateur est connecté
        if (!$session->get('utilisateur_id')) {
            $this->app->redirect('/login');
            exit;
        }
    }
}