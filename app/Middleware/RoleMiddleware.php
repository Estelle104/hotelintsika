<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;

class RoleMiddleware
{
    private Engine $app;

    /** @var array<int> */
    private array $rolesAutorises;

    public function __construct(Engine $app, array $rolesAutorises)
    {
        $this->app = $app;
        $this->rolesAutorises = $rolesAutorises;
    }

    public function before(array $params): void
    {
        $session = $this->app->session();

        $roleUtilisateur = (int) $session->get('utilisateur_role');

        // Vérifier si le rôle est autorisé
        if (!in_array($roleUtilisateur, $this->rolesAutorises, true)) {
            $this->app->halt(403, 'Accès interdit : vous n’avez pas les permissions nécessaires.');
        }
    }
}