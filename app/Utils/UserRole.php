<?php

declare(strict_types=1);

namespace App\Utils;

/**
 * Role IDs follow the insertion order in the seed_roles migration.
 */
final class UserRole
{
    public const VISITEUR = 1;
    public const CLIENT = 2;
    public const GESTIONNAIRE = 3;
    public const ADMINISTRATEUR = 4;

    public static function isManagerOrAdmin(int $roleId): bool
    {
        return $roleId === self::GESTIONNAIRE || $roleId === self::ADMINISTRATEUR;
    }
}
