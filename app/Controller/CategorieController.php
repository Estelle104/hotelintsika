<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use App\Utils\UserRole;
use PDOException;
use RuntimeException;

class CategorieController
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

    private function verifierAcces(bool $gestionnaireSeulement = false): bool
    {
        $id = $this->session->get('utilisateur_id');
        $role = $this->session->get('utilisateur_role');

        if (!$id) {
            $this->app->json(['success' => false, 'message' => 'Veuillez vous connecter.'], 401);
            return false;
        }

        if (!UserRole::isManagerOrAdmin((int) $role)) {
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

    private function jetonCsrfValide(string $token): bool
    {
        $expected = $this->session->get('catalogue_csrf_token');

        return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }

    private function verifierJetonCsrfApi(): bool
    {
        $token = \flight\net\Request::getHeader('X-CSRF-Token');

        if ($this->jetonCsrfValide($token)) {
            return true;
        }

        $this->app->json(['success' => false, 'message' => 'Jeton CSRF invalide.'], 403);
        return false;
    }

    private function verifierJetonCsrfForm(): bool
    {
        $submittedToken = $this->app->request()->data->csrf_token ?? null;
        $token = is_string($submittedToken) ? $submittedToken : '';

        if ($this->jetonCsrfValide($token)) {
            return true;
        }

        $this->app->halt(403, 'Jeton CSRF invalide.');
        return false;
    }

    private function baseUrl(): string
    {
        return (string) $this->app->get('flight.base_url');
    }

    private function identifierRoute(string $id): ?int
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);

        return $validatedId !== false && $validatedId > 0 ? $validatedId : null;
    }

    /**
     * @param array<string,mixed> $categorie
     */
    private function afficherFormulaire(bool $isEdit, array $categorie, string $erreur = ''): void
    {
        $this->app->render('gestionnaire/categories/form', [
            'baseUrl' => $this->baseUrl(),
            'isEdit' => $isEdit,
            'categorie' => $categorie,
            'csrfToken' => $this->obtenirJetonCsrf(),
            'erreur' => $erreur,
        ]);
    }

    public function pageIndex(): void
    {
        $stmt = $this->db->query(
            'SELECT c.id, c.libelle, COUNT(p.id) AS nombre_plats
             FROM categorie c
             LEFT JOIN plat p ON p.id_categorie = c.id AND p.supprime_le IS NULL
             GROUP BY c.id, c.libelle
             ORDER BY c.libelle'
        );
        if ($stmt === false) {
            throw new RuntimeException('Impossible de charger les catégories.');
        }
        $statusValue = $this->app->request()->query->status ?? null;
        $status = is_string($statusValue) ? $statusValue : '';
        $message = [
            'created' => 'Catégorie ajoutée.',
            'updated' => 'Catégorie modifiée.',
            'deleted' => 'Catégorie supprimée.',
            'used' => 'Cette catégorie ne peut pas être supprimée car elle est utilisée par un plat.',
            'missing' => 'Catégorie introuvable.',
        ][$status] ?? '';

        $this->app->render('gestionnaire/categories/index', [
            'baseUrl' => $this->baseUrl(),
            'categories' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'message' => $message,
        ]);
    }

    public function pageCreate(): void
    {
        $this->afficherFormulaire(false, ['libelle' => '']);
    }

    public function pageEdit(string $id): void
    {
        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        $stmt = $this->db->prepare('SELECT id, libelle FROM categorie WHERE id = ?');
        $stmt->execute([$validatedId]);
        $categorie = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$categorie) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        $this->afficherFormulaire(true, $categorie);
    }

    public function pageStore(): void
    {
        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        $libelleValue = $this->app->request()->data->libelle ?? null;
        $libelle = is_string($libelleValue) ? trim($libelleValue) : '';

        if ($libelle === '' || strlen($libelle) > 50) {
            $this->afficherFormulaire(false, ['libelle' => $libelle], 'Le nom de la catégorie doit contenir de 1 à 50 caractères.');
            return;
        }

        try {
            $stmt = $this->db->prepare('INSERT INTO categorie (libelle) VALUES (?)');
            $stmt->execute([$libelle]);
        } catch (PDOException $e) {
            $this->afficherFormulaire(false, ['libelle' => $libelle], 'Cette catégorie existe déjà ou ne peut pas être enregistrée.');
            return;
        }

        $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=created');
    }

    public function pageUpdate(string $id): void
    {
        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        $libelleValue = $this->app->request()->data->libelle ?? null;
        $libelle = is_string($libelleValue) ? trim($libelleValue) : '';
        $categorie = ['id' => $validatedId, 'libelle' => $libelle];

        if ($libelle === '' || strlen($libelle) > 50) {
            $this->afficherFormulaire(true, $categorie, 'Le nom de la catégorie doit contenir de 1 à 50 caractères.');
            return;
        }

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ?');
        $check->execute([$validatedId]);

        if (!$check->fetch()) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        try {
            $stmt = $this->db->prepare('UPDATE categorie SET libelle = ? WHERE id = ?');
            $stmt->execute([$libelle, $validatedId]);
        } catch (PDOException $e) {
            $this->afficherFormulaire(true, $categorie, 'Ce nom de catégorie est déjà utilisé.');
            return;
        }

        $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=updated');
    }

    public function pageDelete(string $id): void
    {
        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ?');
        $check->execute([$validatedId]);

        if (!$check->fetch()) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=missing');
            return;
        }

        try {
            $stmt = $this->db->prepare('DELETE FROM categorie WHERE id = ?');
            $stmt->execute([$validatedId]);
        } catch (PDOException $e) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=used');
            return;
        }

        $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=deleted');
    }

    // GET /categories
    public function index(): void
    {
        if (!$this->verifierAcces()) return;

        $stmt = $this->db->query(
            'SELECT id, libelle FROM categorie ORDER BY libelle'
        );
        if ($stmt === false) {
            throw new RuntimeException('Impossible de charger les catégories.');
        }

        $this->app->json([
            'success' => true,
            'categories' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    // GET /categories/@id
    public function show(int $id): void
    {
        if (!$this->verifierAcces()) return;

        $stmt = $this->db->prepare(
            'SELECT id, libelle FROM categorie WHERE id = ?'
        );
        $stmt->execute([$id]);

        $categorie = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$categorie) {
            $this->app->json(['success' => false, 'message' => 'Catégorie introuvable.'], 404);
            return;
        }

        $this->app->json(['success' => true, 'categorie' => $categorie]);
    }

    // POST /categories
    public function store(): void
    {
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

        $data = $this->app->request()->data;
        $libelle = trim((string) ($data->libelle ?? ''));

        if ($libelle === '') {
            $this->app->json(['success' => false, 'message' => 'Le libellé est obligatoire.'], 400);
            return;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO categorie (libelle) VALUES (?)'
            );
            $stmt->execute([$libelle]);

            $this->app->json([
                'success' => true,
                'message' => 'Catégorie ajoutée.',
                'id' => (int) $this->db->lastInsertId()
            ], 201);
        } catch (PDOException $e) {
            $this->app->json([
                'success' => false,
                'message' => 'Cette catégorie existe peut-être déjà.'
            ], 409);
        }
    }

    // PUT /categories/@id
    public function update(int $id): void
    {
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

        $data = $this->app->request()->data;
        $libelle = trim((string) ($data->libelle ?? ''));

        if ($libelle === '') {
            $this->app->json(['success' => false, 'message' => 'Le libellé est obligatoire.'], 400);
            return;
        }

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ?');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Catégorie introuvable.'], 404);
            return;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE categorie SET libelle = ? WHERE id = ?'
            );
            $stmt->execute([$libelle, $id]);

            $this->app->json(['success' => true, 'message' => 'Catégorie modifiée.']);
        } catch (PDOException $e) {
            $this->app->json(['success' => false, 'message' => 'Ce libellé existe déjà.'], 409);
        }
    }

    // DELETE /categories/@id
    public function delete(int $id): void
    {
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ?');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Catégorie introuvable.'], 404);
            return;
        }

        try {
            $stmt = $this->db->prepare('DELETE FROM categorie WHERE id = ?');
            $stmt->execute([$id]);

            $this->app->json(['success' => true, 'message' => 'Catégorie supprimée.']);
        } catch (PDOException $e) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer cette catégorie : elle est peut-être utilisée par des plats.'
            ], 409);
        }
    }
}