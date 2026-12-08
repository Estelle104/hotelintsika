<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class RoleMiddleware
{
    private Engine $app;
    private Session $session;

    /** @var array<int,int> */
    private array $rolesAutorises;

    /**
     * @param array<int,int> $rolesAutorises
     */
    public function __construct(Engine $app, Session $session, array $rolesAutorises)
    {
        $this->app = $app;
        $this->session = $session;
        $this->rolesAutorises = $rolesAutorises;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): void
    {
        $roleUtilisateur = (int) $this->session->get('utilisateur_role');

        // Vérifier si le rôle est autorisé
        if (!in_array($roleUtilisateur, $this->rolesAutorises, true)) {
            $this->app->halt(403, 'Accès interdit : vous n’avez pas les permissions nécessaires.');
        }
    }
}