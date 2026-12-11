<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;

final class AdminJournalController
{
    public function __construct(
        private Engine $app,
        private SimplePdo $db,
        private Session $session
    ) {
    }

    /** GET /admin/journal */
    public function index(): void
    {
        $page = filter_var($this->app->request()->query->page ?? 1, FILTER_VALIDATE_INT);
        $page = is_int($page) && $page > 0 ? $page : 1;
        $perPage = 20;
        $action = trim((string) ($this->app->request()->query->action ?? ''));
        $userId = filter_var($this->app->request()->query->utilisateur ?? '', FILTER_VALIDATE_INT);
        $date = trim((string) ($this->app->request()->query->date ?? ''));

        $where = ["j.action NOT IN ('connexion_reussie', 'connexion_echouee')"];
        $params = [];
        if ($action !== '') {
            $where[] = 'j.action = ?';
            $params[] = $action;
        }
        if (is_int($userId) && $userId > 0) {
            $where[] = 'j.id_utilisateur = ?';
            $params[] = $userId;
        }
        if ($date !== '') {
            $where[] = 'date(j.cree_le) = ?';
            $params[] = $date;
        }

        $condition = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $count = $this->db->prepare('SELECT COUNT(*) FROM journal_actions j' . $condition);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);

        $stmt = $this->db->prepare(
            "SELECT j.id, j.action, j.cible_type, j.cible_id, j.details, j.cree_le,
                    j.id_utilisateur, u.nom AS utilisateur,
                    CASE j.cible_type
                        WHEN 'plat' THEN (SELECT nom FROM plat WHERE id = j.cible_id)
                        WHEN 'client' THEN (SELECT nom FROM client WHERE id = j.cible_id)
                        WHEN 'categorie' THEN (SELECT libelle FROM categorie WHERE id = j.cible_id)
                        WHEN 'commande' THEN 'Commande #' || j.cible_id
                        WHEN 'utilisateur' THEN (SELECT nom FROM utilisateur WHERE id = j.cible_id)
                        ELSE NULL
                    END AS cible_nom
             FROM journal_actions j
             LEFT JOIN utilisateur u ON u.id = j.id_utilisateur" . $condition . '
             ORDER BY j.id DESC LIMIT ? OFFSET ?'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key + 1, $value);
        }
        $stmt->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
        $stmt->bindValue(count($params) + 2, ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();

        $this->app->render('admin/journal', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => (string) $this->session->get('catalogue_csrf_token'),
            'journal' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'page' => $page,
            'pages' => $pages,
            'action' => $action,
            'utilisateur' => $userId ?: '',
            'date' => $date,
        ]);
    }
}
