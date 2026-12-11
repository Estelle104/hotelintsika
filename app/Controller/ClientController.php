<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use PDOException;
use App\Utils\UserRole;

class ClientController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(
        Engine $app,
        SimplePdo $db,
        Session $session
    ) {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    /**
     * Vérifie que l'utilisateur est connecté
     * et possède un rôle autorisé.
     */
    private function verifierAcces(): bool
    {
        $idUtilisateur = $this->session->get('utilisateur_id');
        $role = $this->session->get('utilisateur_role');

        if (!$idUtilisateur) {
            $this->app->json([
                'success' => false,
                'message' => 'Veuillez vous connecter.'
            ], 401);

            return false;
        }

        if (!UserRole::isManagerOrAdmin((int) $role)) {
            $this->app->json([
                'success' => false,
                'message' => 'Accès interdit.'
            ], 403);

            return false;
        }

        return true;
    }

    /**
     * GET /clients
     * Liste tous les clients actifs.
     */
    public function index(): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT *
             FROM client
             WHERE supprime_le IS NULL
             ORDER BY id DESC'
        );

        $stmt->execute();

        $this->app->json([
            'success' => true,
            'clients' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    /**
     * GET /gestionnaire/clients
     * Affiche les clients actifs dans l'espace gestionnaire.
     */
    public function pageIndex(): void
    {
        $stmt = $this->db->prepare(
            'SELECT id, nom, telephone, email, adresse, cree_le
             FROM client
             WHERE supprime_le IS NULL
             ORDER BY id DESC'
        );
        $stmt->execute();

        $this->app->render('gestionnaire/clients/index', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'activePage' => 'clients',
            'clients' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'csrfToken' => (string) $this->session->get('catalogue_csrf_token'),
        ]);
    }

    /**
     * GET /clients/@id
     * Affiche un client.
     */
    public function show(int $id): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT *
             FROM client
             WHERE id = ? AND supprime_le IS NULL'
        );

        $stmt->execute([$id]);

        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$client) {
            $this->app->json([
                'success' => false,
                'message' => 'Client introuvable.'
            ], 404);

            return;
        }

        $this->app->json([
            'success' => true,
            'client' => $client
        ]);
    }

    /**
     * POST /clients
     * Ajoute un nouveau client.
     */
    public function store(): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $data = $this->app->request()->data;

        $nom = trim((string) ($data->nom ?? ''));

        $telephone = trim((string) ($data->telephone ?? ''));
        $email = trim((string) ($data->email ?? ''));
        $adresse = trim((string) ($data->adresse ?? ''));

        if ($nom === '') {
            $this->app->json([
                'success' => false,
                'message' => 'Le nom du client est obligatoire.'
            ], 400);

            return;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO client (nom, telephone, email, adresse)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $nom,
                $telephone !== '' ? $telephone : null,
                $email !== '' ? $email : null,
                $adresse !== '' ? $adresse : null
            ]);

            $id = (int) $this->db->lastInsertId();

            $this->app->json([
                'success' => true,
                'message' => 'Client ajouté avec succès.',
                'id' => $id
            ], 201);

        } catch (PDOException $e) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible d’ajouter le client. Vérifiez notamment son numéro de téléphone.'
            ], 409);
        }
    }

    /**
     * PUT /clients/@id
     * Modifie un client.
     */
    public function update(int $id): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $data = $this->app->request()->data;

        $nom = trim((string) ($data->nom ?? ''));

        $telephone = trim((string) ($data->telephone ?? ''));
        $email = trim((string) ($data->email ?? ''));
        $adresse = trim((string) ($data->adresse ?? ''));

        if ($nom === '') {
            $this->app->json([
                'success' => false,
                'message' => 'Le nom du client est obligatoire.'
            ], 400);

            return;
        }

        $check = $this->db->prepare(
            'SELECT id FROM client
             WHERE id = ? AND supprime_le IS NULL'
        );

        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json([
                'success' => false,
                'message' => 'Client introuvable.'
            ], 404);

            return;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE client
                 SET nom = ?, telephone = ?, email = ?, adresse = ?
                 WHERE id = ? AND supprime_le IS NULL'
            );

            $stmt->execute([
                $nom,
                $telephone !== '' ? $telephone : null,
                $email !== '' ? $email : null,
                $adresse !== '' ? $adresse : null,
                $id
            ]);

            $this->app->json([
                'success' => true,
                'message' => 'Client modifié avec succès.'
            ]);

        } catch (PDOException $e) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de modifier le client. Vérifiez notamment son numéro de téléphone.'
            ], 409);
        }
    }

    /**
     * DELETE /clients/@id
     * Effectue une suppression logique.
     */
    public function delete(int $id): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE client
             SET supprime_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL'
        );

        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Client introuvable ou déjà supprimé.'
            ], 404);

            return;
        }

        $this->app->json([
            'success' => true,
            'message' => 'Client supprimé avec succès.'
        ]);
    }
}
