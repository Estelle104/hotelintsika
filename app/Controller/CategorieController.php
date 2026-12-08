<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use App\Utils\UserRole;
use PDOException;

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

    private function verifierAcces(): bool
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

    // GET /categories
    public function index(): void
    {
        if (!$this->verifierAcces()) return;

        $stmt = $this->db->query(
            'SELECT id, libelle FROM categorie ORDER BY libelle'
        );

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
        if (!$this->verifierAcces()) return;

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
        if (!$this->verifierAcces()) return;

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
        if (!$this->verifierAcces()) return;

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