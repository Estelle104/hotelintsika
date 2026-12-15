<?php

declare (strict_types=1);
namespace App\Model;

use InvalidArgumentException;
use PDO;
/** Common prepared CRUD operations for application models. */
trait CrudModelTrait
{
    /** @var list<string> */
    protected const COLONNES = [];
    /** @return list<array<string,mixed>> */
    public function lister(): array
    {
        $stmt = $this->databaseConnection->query('SELECT * FROM ' . $this->tableName() . ' ORDER BY id');
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    /** @return array<string,mixed>|null */
    public function trouver(int $id): ?array
    {
        $stmt = $this->databaseConnection->prepare('SELECT * FROM ' . $this->tableName() . ' WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($result) ? $result : null;
    }
    /** @param array<string,mixed> $data */
    public function creer(array $data): int
    {
        $data = $this->filtrer($data);
        if ($data === []) {
            throw new InvalidArgumentException('Aucune donnée valide fournie.');
        }
        $colonnes = array_keys($data);
        $placeholders = array_map(static fn(string $colonne): string => ':' . $colonne, $colonnes);
        $stmt = $this->databaseConnection->prepare(sprintf('INSERT INTO %s (%s) VALUES (%s)', $this->tableName(), implode(', ', $colonnes), implode(', ', $placeholders)));
        $stmt->execute($data);
        return (int) $this->databaseConnection->lastInsertId();
    }
    /** @param array<string,mixed> $data */
    public function modifier(int $id, array $data): bool
    {
        $data = $this->filtrer($data);
        if ($data === []) {
            return false;
        }
        $sets = array_map(static fn(string $colonne): string => $colonne . ' = :' . $colonne, array_keys($data));
        $stmt = $this->databaseConnection->prepare(sprintf('UPDATE %s SET %s WHERE id = :id', $this->tableName(), implode(', ', $sets)));
        $stmt->execute($data + ['id' => $id]);
        return $stmt->rowCount() > 0;
    }
    public function supprimer(int $id): bool
    {
        $sql = in_array('supprime_le', static::COLONNES, true) ? 'UPDATE ' . $this->tableName() . ' SET supprime_le = CURRENT_TIMESTAMP WHERE id = :id' : 'DELETE FROM ' . $this->tableName() . ' WHERE id = :id';
        $stmt = $this->databaseConnection->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
    /** @param array<string,mixed> $data @return array<string,mixed> */
    private function filtrer(array $data): array
    {
        return array_intersect_key($data, array_flip(static::COLONNES));
    }
    private function tableName(): string
    {
        return (string) $this->table;
    }
}
