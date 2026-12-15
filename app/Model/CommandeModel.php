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
    public function lister(): array
    {
        $stmt = $this->databaseConnection->query('SELECT * FROM commande WHERE supprime_le IS NULL ORDER BY id');
        return $this->fetchRows($stmt);
    }
    public function trouver(int $id): ?array
    {
        $stmt = $this->databaseConnection->prepare('SELECT * FROM commande WHERE id = :id AND supprime_le IS NULL');
        $stmt->execute(['id' => $id]);
        $rows = $this->fetchRows($stmt);
        $commande = $rows[0] ?? false;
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

    public function possedeUnPaiement(int $idCommande): bool
    {
        $stmt = $this->databaseConnection->prepare(
            'SELECT COUNT(*) FROM paiement WHERE id_commande = ?'
        );
        $stmt->execute([$idCommande]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function trouverClientId(int $utilisateurId): ?int
    {
        $stmt = $this->databaseConnection->prepare(
            'SELECT id FROM client WHERE id_utilisateur = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$utilisateurId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    /** @return array{commande: array<string,mixed>|null, lignes: list<array<string,mixed>>, historique: list<array<string,mixed>>} */
    public function details(int $idCommande, ?int $clientId = null): array
    {
        $sql = 'SELECT c.*, cl.nom AS nom_client, s.libelle AS statut,
                       ml.libelle AS mode_livraison
                FROM commande c
                INNER JOIN client cl ON cl.id = c.id_client
                LEFT JOIN statut s ON s.id = c.id_statut
                LEFT JOIN mode_livraison ml ON ml.id = c.mode_livraison
                WHERE c.id = ? AND c.supprime_le IS NULL';
        $params = [$idCommande];
        if ($clientId !== null) {
            $sql .= ' AND c.id_client = ?';
            $params[] = $clientId;
        }
        $stmt = $this->databaseConnection->prepare($sql);
        $stmt->execute($params);
        $rows = $this->fetchRows($stmt);
        $commande = $rows[0] ?? false;

        if (!is_array($commande)) {
            return ['commande' => null, 'lignes' => [], 'historique' => []];
        }

        $stmt = $this->databaseConnection->prepare(
            'SELECT cl.id_plat, p.nom, cl.quantite, cl.prix_unitaire,
                    (cl.quantite * cl.prix_unitaire) AS sous_total
             FROM commande_ligne cl
             INNER JOIN plat p ON p.id = cl.id_plat
             WHERE cl.id_commande = ? ORDER BY p.nom'
        );
        $stmt->execute([$idCommande]);
        $lignes = $this->fetchRows($stmt);

        $stmt = $this->databaseConnection->prepare(
            'SELECT h.daty, s.libelle AS statut, a.libelle AS ancien_statut,
                    u.nom AS modifie_par
             FROM histo_commande h
             INNER JOIN statut s ON s.id = h.id_statut
             LEFT JOIN statut a ON a.id = h.ancien_statut_id
             LEFT JOIN utilisateur u ON u.id = h.id_utilisateur
             WHERE h.id_commande = ? ORDER BY h.daty, h.id'
        );
        $stmt->execute([$idCommande]);

        return [
            'commande' => $commande,
            'lignes' => $lignes,
            'historique' => $this->fetchRows($stmt),
        ];
    }

    /** @return list<array<string,mixed>> */
    private function fetchRows($statement): array
    {
        $rows = [];
        while (true) {
            $row = new \stdClass();
            if ($statement->fetch($row) === false) {
                break;
            }
            $rows[] = get_object_vars($row);
        }

        return $rows;
    }
}
