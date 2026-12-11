<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use Throwable;

/**
 * Journal des actions sensibles (table journal_actions).
 *
 * Best effort : un échec d'écriture ne doit jamais casser l'opération métier
 * en cours (par exemple si la migration n'a pas encore été appliquée).
 * Aucune donnée sensible (mot de passe, jeton) ne doit être passée en $details.
 */
final class Journal
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function enregistrer(
        ?int $idUtilisateur,
        string $action,
        ?string $cibleType = null,
        ?int $cibleId = null,
        ?string $details = null
    ): void {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO journal_actions (id_utilisateur, action, cible_type, cible_id, details)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $idUtilisateur,
                $action,
                $cibleType,
                $cibleId,
                $details !== null && $details !== '' ? mb_substr($details, 0, 255) : null,
            ]);
        } catch (Throwable) {
            // Journal best effort : ne jamais faire échouer l'action principale.
        }
    }
}
