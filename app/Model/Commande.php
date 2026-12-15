<?php

declare (strict_types=1);
namespace App\Model;

use flight\ActiveRecord;
use PDO;
use InvalidArgumentException;
/** @property int $id @property int $id_client @property int|null $cree_par @property string $date_commande @property int|null $mode_livraison @property string|null $adresse_livraison @property int|null $id_statut @property string|null $supprime_le @property string|null $deleted_at @property int $montant_total */
class Commande extends ActiveRecord
{
    /** @var list<string> */
    private const COLONNES = ['id_client', 'cree_par', 'date_commande', 'mode_livraison', 'adresse_livraison', 'id_statut', 'montant_total'];
    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'commande');
    }
    public function lister(): array
    {
        $stmt = $this->databaseConnection->query('SELECT * FROM commande WHERE supprime_le IS NULL ORDER BY id');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    public function trouver(int $id): ?array
    {
        $stmt = $this->databaseConnection->prepare('SELECT * FROM commande WHERE id = :id AND supprime_le IS NULL');
        $stmt->execute(['id' => $id]);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($commande) ? $commande : null;
    }
    public function creer(array $data): int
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
    public function modifier(int $id, array $data): bool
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
    private function filtrer(array $data): array
    {
        return array_intersect_key($data, array_flip(self::COLONNES));
    }
}
