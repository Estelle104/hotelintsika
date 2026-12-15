<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Journal;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;

final class CorbeilleController
{
    public function __construct(
        private Engine $app,
        private SimplePdo $db,
        private Session $session
    ) {
    }

    public function index(): void
    {
        $elements = [];
        $tables = [
            'plat' => 'nom',
            'client' => 'nom',
            'commande' => "'Commande #' || id",
        ];
        foreach ($tables as $table => $label) {
            $stmt = $this->db->query(
                "SELECT id, {$label} AS nom, supprime_le FROM {$table}
                 WHERE supprime_le IS NOT NULL ORDER BY supprime_le DESC"
            );
            if ($stmt !== false) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
                    $elements[] = ['table' => $table, 'id' => $ligne['id'], 'nom' => $ligne['nom'] ?? ('Commande #' . $ligne['id']), 'date' => $ligne['supprime_le']];
                }
            }
        }

        $this->app->render('admin/corbeille', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'elements' => $elements,
        ]);
    }

    public function restaurer(): void
    {
        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $table = (string) ($this->app->request()->data->table ?? '');
        $id = filter_var($this->app->request()->data->id ?? '', FILTER_VALIDATE_INT);
        if (!in_array($table, ['plat', 'client', 'commande'], true) || !is_int($id) || $id < 1) {
            $this->app->halt(400, 'Élément invalide.');
            return;
        }
        $stmt = $this->db->prepare("UPDATE {$table} SET supprime_le = NULL WHERE id = ?");
        $stmt->execute([$id]);
        (new Journal($this->db))->enregistrer((int) $this->session->get('utilisateur_id'), 'element_restaure', $table, $id);
        $this->app->redirect((string) $this->app->get('flight.base_url') . 'admin/corbeille');
    }

    /**
     * Suppression définitive depuis la corbeille (administrateur, garde de route).
     * Refusée si des données liées existent encore (intégrité).
     * Restaurer un élément ne restaure pas ses données liées supprimées
     * séparément : chaque restauration est explicite, élément par élément.
     */
    public function supprimerDefinitif(): void
    {
        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $table = (string) ($this->app->request()->data->table ?? '');
        $id = filter_var($this->app->request()->data->id ?? '', FILTER_VALIDATE_INT);

        if (!in_array($table, ['plat', 'client', 'commande'], true) || !is_int($id) || $id < 1) {
            $this->app->halt(400, 'Élément invalide.');
            return;
        }

        $stmt = $this->db->prepare("SELECT id FROM {$table} WHERE id = ? AND supprime_le IS NOT NULL");
        $stmt->execute([$id]);

        if (!$stmt->fetch()) {
            $this->app->halt(404, 'Élément introuvable dans la corbeille.');
            return;
        }

        $bloquePar = $this->tableLieeExistante($table, $id);

        if ($bloquePar !== null) {
            $this->app->halt(409, 'Suppression définitive impossible : des données liées existent encore (' . $bloquePar . ').');
            return;
        }

        $this->db->beginTransaction();

        try {
            if ($table === 'commande') {
                $supprLignes = $this->db->prepare('DELETE FROM commande_ligne WHERE id_commande = ?');
                $supprLignes->execute([$id]);
                $supprHisto = $this->db->prepare('DELETE FROM histo_commande WHERE id_commande = ?');
                $supprHisto->execute([$id]);
            }

            $stmt = $this->db->prepare("DELETE FROM {$table} WHERE id = ?");
            $stmt->execute([$id]);
            $this->db->commit();
        } catch (\Throwable) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->app->halt(500, 'Impossible de supprimer définitivement cet élément.');
            return;
        }

        (new Journal($this->db))->enregistrer(
            (int) $this->session->get('utilisateur_id'),
            'element_supprime_definitivement',
            $table,
            $id
        );

        $this->app->redirect((string) $this->app->get('flight.base_url') . 'admin/corbeille');
    }

    /** Retourne un libellé si une table liée contient encore des lignes pour cet élément. */
    private function tableLieeExistante(string $table, int $id): ?string
    {
        $requetes = [
            'plat' => [
                'SELECT COUNT(*) FROM commande_ligne WHERE id_plat = ?' => 'lignes de commande',
                'SELECT COUNT(*) FROM panier_ligne WHERE id_plat = ?' => 'lignes de panier',
            ],
            'client' => [
                'SELECT COUNT(*) FROM commande WHERE id_client = ?' => 'commandes du client',
                'SELECT COUNT(*) FROM panier WHERE id_client = ?' => 'panier du client',
            ],
            'commande' => [
                'SELECT COUNT(*) FROM paiement WHERE id_commande = ?' => 'paiements de la commande',
            ],
        ];

        foreach ($requetes[$table] as $sql => $libelle) {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$id]);

            if ((int) $stmt->fetchColumn() > 0) {
                return $libelle;
            }
        }

        return null;
    }

    private function obtenirJetonCsrf(): string
    {
        $token = $this->session->get('catalogue_csrf_token');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('catalogue_csrf_token', $token);
        }

        return $token;
    }

    private function verifierJetonCsrf(): bool
    {
        $submittedToken = $this->app->request()->data->csrf_token ?? null;
        $expectedToken = $this->session->get('catalogue_csrf_token');

        if (
            !is_string($submittedToken)
            || !is_string($expectedToken)
            || $expectedToken === ''
            || !hash_equals($expectedToken, $submittedToken)
        ) {
            $this->app->halt(403, 'Jeton CSRF invalide.');
            return false;
        }

        return true;
    }
}
