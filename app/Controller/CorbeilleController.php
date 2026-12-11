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
            'csrfToken' => (string) $this->session->get('catalogue_csrf_token'),
            'elements' => $elements,
        ]);
    }

    public function restaurer(): void
    {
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
}
