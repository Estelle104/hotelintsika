<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use flight\database\SimplePdo;
use PDO;
use InvalidArgumentException;

class CommandeModel extends ActiveRecord
{

    private const COLONNES = ['id_client', 'cree_par', 'date_commande', 'mode_livraison', 'adresse_livraison', 'id_statut', 'montant_total'];
    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'commande');
    }
    public static function lister(): array
    {
        $stmt = $this->databaseConnection->query('SELECT * FROM commande WHERE supprime_le IS NULL ORDER BY id');
        return $this->fetchRows($stmt);
    }
    public static function trouver(int $id): ?array
    {
        $stmt = $this->databaseConnection->prepare('SELECT * FROM commande WHERE id = :id AND supprime_le IS NULL');
        $stmt->execute(['id' => $id]);
        $rows = $this->fetchRows($stmt);
        $commande = $rows[0] ?? false;
        return is_array($commande) ? $commande : null;
    }
    public static function creer(array $data): int
    {
        $data = $this->filtrer($data);
        if ($data === []) {
            throw new InvalidArgumentException('Aucune donnée valide fournie.');
        }
        $colonnes = array_keys($data);
        $placeholders = array_map(static fn(string $colonne): string => ':' . $colonne, $colonnes);
        $sql = sprintf('INSERT INTO commande (%s) VALUES (%s)', implode(', ', $colonnes), implode(', ', $placeholders));
        $stmt = $this->databaseConnection->prepare($sql);
        $stmt->execute($data);
        return (int) $this->databaseConnection->lastInsertId();
    }
    public static function modifier(int $id, array $data): bool
    {
        $data = $this->filtrer($data);
        if ($data === []) {
            return false;
        }
        $sets = array_map(static fn(string $colonne): string => $colonne . ' = :' . $colonne, array_keys($data));
        $stmt = $this->databaseConnection->prepare('UPDATE commande SET ' . implode(', ', $sets) . ' WHERE id = :id AND supprime_le IS NULL');
        $stmt->execute($data + ['id' => $id]);
        return $stmt->rowCount() > 0;
    }
    public function supprimer(int $id): bool
    {
        $stmt = $this->databaseConnection->prepare("UPDATE commande SET supprime_le = CURRENT_TIMESTAMP WHERE id = :id AND supprime_le IS NULL");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}