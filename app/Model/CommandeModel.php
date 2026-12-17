<?php

declare(strict_types=1);

namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use InvalidArgumentException;

class CommandeModel extends ActiveRecord
{
    private const COLONNES = [
        'id_client',
        'cree_par',
        'date_commande',
        'mode_livraison',
        'adresse_livraison',
        'id_statut',
        'montant_total'
    ];

    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'commande');
    }

    private function filtrer(array $data): array
    {
        return array_intersect_key($data, array_flip(self::COLONNES));
    }


    public static function lister(): array
    {
        $model = new self(\Flight::db());

        $stmt = $model->db->query(
            'SELECT * FROM commande WHERE supprime_le IS NULL ORDER BY id'
        );

        return $stmt->fetchAll();
    }

    public static function trouver(int $id): ?array
    {
        $model = new self(\Flight::db());

        $stmt = $model->db->prepare(
            'SELECT * FROM commande WHERE id = :id AND supprime_le IS NULL'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetch() ?: null;
    }

    public static function creer(array $data): int
    {
        $model = new self(\Flight::db());
        $data  = $model->filtrer($data);

        if ($data === []) {
            throw new InvalidArgumentException('Aucune donnée valide fournie.');
        }

        $colonnes    = array_keys($data);
        $placeholders = array_map(fn(string $c): string => ':' . $c, $colonnes);

        $sql = sprintf(
            'INSERT INTO commande (%s) VALUES (%s)',
            implode(', ', $colonnes),
            implode(', ', $placeholders)
        );

        $stmt = $model->db->prepare($sql);
        $stmt->execute($data);

        return (int) $model->db->lastInsertId();
    }

    public static function modifier(int $id, array $data): bool
    {
        $model = new self(\Flight::db());
        $data  = $model->filtrer($data);

        if ($data === []) {
            return false;
        }


        $sets = array_map(
            fn(string $c): string => $c . ' = :' . $c,
            array_keys($data)
        );

        $sql = 'UPDATE commande SET ' . implode(', ', $sets)
            . ' WHERE id = :id AND supprime_le IS NULL';

        $stmt = $model->db->prepare($sql);
        $stmt->execute($data + ['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public static function supprimer(int $id): bool
    {
        $model = new self(\Flight::db());

        $stmt = $model->db->prepare(
            'UPDATE commande SET supprime_le = CURRENT_TIMESTAMP
             WHERE id = :id AND supprime_le IS NULL'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, string>
     */
    public static function valider(array $data): array
    {
        $erreurs = [];

        $client = $data['client'] ?? $data['id_client'] ?? null;
        if (empty($client)) {
            $erreurs['client'] = 'obligatoire';
        }

        $montant = $data['montant'] ?? $data['montant_total'] ?? null;
        $estEntierPositif = is_int($montant)
            ? $montant > 0
            : (is_string($montant) && preg_match('/^\d+$/', $montant) === 1 && (int) $montant > 0);

        if (!$estEntierPositif) {
            $erreurs['montant'] = 'entier positif attendu';
        }

        return $erreurs;
    }
}
