<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PDOException;

/**
 * Modes de livraison (cahier 4.10) : consultation pour tout utilisateur
 * connecté, gestion réservée aux gestionnaires/administrateurs.
 * Un mode encore utilisé par une commande ne peut pas être supprimé.
 */
class ModeLivraisonController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /** GET /modes-livraison */
    public function index(): void
    {
        if (!$this->session->get('utilisateur_id')) {
            $this->app->json(['success' => false, 'message' => 'Veuillez vous connecter.'], 401);
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT m.id, m.libelle, COUNT(c.id) AS nb_commandes
             FROM mode_livraison m
             LEFT JOIN commande c ON c.mode_livraison = m.id
             GROUP BY m.id, m.libelle
             ORDER BY m.libelle'
        );
        $stmt->execute();

        $this->app->json([
            'success' => true,
            'modes_livraison' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    /** POST /modes-livraison */
    public function store(): void
    {
        if (!$this->verifierGestionnaire() || !$this->verifierJetonCsrf()) {
            return;
        }

        $libelle = $this->lireLibelle();

        if ($libelle === null) {
            return;
        }

        try {
            $stmt = $this->db->prepare('INSERT INTO mode_livraison (libelle) VALUES (?)');
            $stmt->execute([$libelle]);

            $this->app->json([
                'success' => true,
                'message' => 'Mode de livraison ajouté.',
                'id' => (int) $this->db->lastInsertId(),
            ], 201);
        } catch (PDOException) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible d’ajouter ce mode : ce libellé existe peut-être déjà.',
            ], 409);
        }
    }

    /** PUT /modes-livraison/@id */
    public function update(int $id): void
    {
        if (!$this->verifierGestionnaire() || !$this->verifierJetonCsrf()) {
            return;
        }

        $libelle = $this->lireLibelle();

        if ($libelle === null) {
            return;
        }

        $check = $this->db->prepare('SELECT id FROM mode_livraison WHERE id = ?');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Mode de livraison introuvable.'], 404);
            return;
        }

        try {
            $stmt = $this->db->prepare('UPDATE mode_livraison SET libelle = ? WHERE id = ?');
            $stmt->execute([$libelle, $id]);

            $this->app->json(['success' => true, 'message' => 'Mode de livraison modifié.']);
        } catch (PDOException) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de modifier ce mode : ce libellé existe peut-être déjà.',
            ], 409);
        }
    }

    /** DELETE /modes-livraison/@id — refusé s'il est encore utilisé par une commande. */
    public function delete(int $id): void
    {
        if (!$this->verifierGestionnaire() || !$this->verifierJetonCsrf()) {
            return;
        }

        $check = $this->db->prepare('SELECT id FROM mode_livraison WHERE id = ?');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Mode de livraison introuvable.'], 404);
            return;
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM commande WHERE mode_livraison = ?');
        $stmt->execute([$id]);

        if ((int) $stmt->fetchColumn() > 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Ce mode est encore utilisé par une ou plusieurs commandes : suppression impossible.',
            ], 409);
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM mode_livraison WHERE id = ?');
        $stmt->execute([$id]);

        $this->app->json(['success' => true, 'message' => 'Mode de livraison supprimé.']);
    }

    /** GET /gestionnaire/modes-livraison */
    public function pageIndex(): void
    {
        if (!$this->session->get('utilisateur_id')) {
            $this->app->redirect('/login');
            return;
        }

        if (!UserRole::isManagerOrAdmin((int) $this->session->get('utilisateur_role'))) {
            $this->app->halt(403, 'Accès réservé aux gestionnaires et administrateurs.');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT m.id, m.libelle, COUNT(c.id) AS nb_commandes
             FROM mode_livraison m
             LEFT JOIN commande c ON c.mode_livraison = m.id
             GROUP BY m.id, m.libelle
             ORDER BY m.libelle'
        );
        $stmt->execute();

        $this->app->render('gestionnaire/modes-livraison/index', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'modes' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    private function lireLibelle(): ?string
    {
        $data = $this->app->request()->data;
        $libelle = trim((string) ($data->libelle ?? ''));

        if ($libelle === '' || strlen($libelle) > 50) {
            $this->app->json([
                'success' => false,
                'message' => 'Le libellé est obligatoire (50 caractères maximum).',
            ], 400);
            return null;
        }

        return $libelle;
    }

    private function verifierGestionnaire(): bool
    {
        if (!$this->session->get('utilisateur_id')) {
            $this->app->json(['success' => false, 'message' => 'Veuillez vous connecter.'], 401);
            return false;
        }

        if (!UserRole::isManagerOrAdmin((int) $this->session->get('utilisateur_role'))) {
            $this->app->json(['success' => false, 'message' => 'Accès interdit.'], 403);
            return false;
        }

        return true;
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
        $expected = $this->session->get('catalogue_csrf_token');
        $header = \flight\net\Request::getHeader('X-CSRF-Token');
        $champ = $this->app->request()->data->csrf_token ?? null;

        foreach ([$header, is_string($champ) ? $champ : ''] as $token) {
            if (is_string($expected) && $expected !== '' && hash_equals($expected, $token)) {
                return true;
            }
        }

        $this->app->json(['success' => false, 'message' => 'Jeton CSRF invalide.'], 403);
        return false;
    }
}
