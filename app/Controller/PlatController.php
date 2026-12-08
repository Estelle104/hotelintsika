<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use PDOException;
use RuntimeException;

class PlatController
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

        if (!in_array((int) $role, [1, 2], true)) {
            $this->app->json(['success' => false, 'message' => 'Accès interdit.'], 403);
            return false;
        }

        return true;
    }

    public function pageIndex(): void
    {
        $this->app->render('gestionnaire/plats/index', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
        ]);
    }

    public function pageCreate(): void
    {
        $this->app->render('gestionnaire/plats/form', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'isEdit' => false,
        ]);
    }

    public function pageEdit(): void
    {
        $this->app->render('gestionnaire/plats/form', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'isEdit' => true,
        ]);
    }

    /**
     * Enregistre une photo et retourne son chemin public.
     * Champ attendu : photo
     */
    private function enregistrerPhoto(): ?string
    {
        if (!isset($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $photo = $_FILES['photo'];

        if ($photo['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erreur lors de l’envoi de la photo.');
        }

        if ($photo['size'] > 5 * 1024 * 1024) {
            throw new RuntimeException('La photo ne doit pas dépasser 5 Mo.');
        }

        if (!is_uploaded_file($photo['tmp_name'])) {
            throw new RuntimeException('Fichier envoyé invalide.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($photo['tmp_name']);

        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($extensions[$mime])) {
            throw new RuntimeException('Format accepté : JPG, PNG ou WEBP.');
        }

        $dossier = dirname(__DIR__, 2) . '/public/uploads/plats';

        if (!is_dir($dossier) && !mkdir($dossier, 0755, true) && !is_dir($dossier)) {
            throw new RuntimeException('Impossible de créer le dossier des photos.');
        }

        $nomFichier = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];

        if (!move_uploaded_file($photo['tmp_name'], $dossier . '/' . $nomFichier)) {
            throw new RuntimeException('Impossible d’enregistrer la photo.');
        }

        return '/uploads/plats/' . $nomFichier;
    }

    // GET /plats
    public function index(): void
    {
        if (!$this->verifierAcces()) return;

        $stmt = $this->db->query(
            'SELECT p.id, p.nom, p.prix, p.id_categorie,
                    c.libelle AS categorie, p.descriptions,
                    p.photo_url, p.disponible
             FROM plat p
             INNER JOIN categorie c ON c.id = p.id_categorie
             WHERE p.supprime_le IS NULL
             ORDER BY p.id DESC'
        );

        $this->app->json([
            'success' => true,
            'plats' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    // GET /plats/@id
    public function show(int $id): void
    {
        if (!$this->verifierAcces()) return;

        $stmt = $this->db->prepare(
            'SELECT p.*, c.libelle AS categorie
             FROM plat p
             INNER JOIN categorie c ON c.id = p.id_categorie
             WHERE p.id = ? AND p.supprime_le IS NULL'
        );
        $stmt->execute([$id]);

        $plat = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plat) {
            $this->app->json(['success' => false, 'message' => 'Plat introuvable.'], 404);
            return;
        }

        $this->app->json(['success' => true, 'plat' => $plat]);
    }

    // POST /plats
    // Envoi multipart/form-data avec éventuellement le champ photo.
    public function store(): void
    {
        if (!$this->verifierAcces()) return;

        $data = $this->app->request()->data;

        $nom = trim((string) ($data->nom ?? ''));
        $prix = filter_var($data->prix ?? null, FILTER_VALIDATE_INT);
        $idCategorie = filter_var($data->id_categorie ?? null, FILTER_VALIDATE_INT);
        $description = trim((string) ($data->descriptions ?? ''));

        if ($nom === '' || $prix === false || $prix <= 0 || $idCategorie === false || $idCategorie <= 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Nom, prix positif et catégorie valide sont obligatoires.'
            ], 400);
            return;
        }

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ?');
        $check->execute([$idCategorie]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Catégorie introuvable.'], 400);
            return;
        }

        try {
            $photoUrl = $this->enregistrerPhoto();

            $stmt = $this->db->prepare(
                'INSERT INTO plat (nom, prix, id_categorie, descriptions, photo_url)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $nom,
                $prix,
                $idCategorie,
                $description !== '' ? $description : null,
                $photoUrl
            ]);

            $this->app->json([
                'success' => true,
                'message' => 'Plat ajouté avec succès.',
                'id' => (int) $this->db->lastInsertId(),
                'photo_url' => $photoUrl
            ], 201);

        } catch (RuntimeException $e) {
            $this->app->json(['success' => false, 'message' => $e->getMessage()], 400);
        } catch (PDOException $e) {
            $this->app->json(['success' => false, 'message' => 'Erreur lors de l’ajout du plat.'], 409);
        }
    }

    // PUT /plats/@id
    // Modifie les informations du plat, sans changer sa photo.
    public function update(int $id): void
    {
        if (!$this->verifierAcces()) return;

        $data = $this->app->request()->data;

        $nom = trim((string) ($data->nom ?? ''));
        $prix = filter_var($data->prix ?? null, FILTER_VALIDATE_INT);
        $idCategorie = filter_var($data->id_categorie ?? null, FILTER_VALIDATE_INT);
        $description = trim((string) ($data->descriptions ?? ''));

        if ($nom === '' || $prix === false || $prix <= 0 || $idCategorie === false || $idCategorie <= 0) {
            $this->app->json(['success' => false, 'message' => 'Informations du plat invalides.'], 400);
            return;
        }

        $check = $this->db->prepare(
            'SELECT id FROM plat WHERE id = ? AND supprime_le IS NULL'
        );
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Plat introuvable.'], 404);
            return;
        }

        $checkCategorie = $this->db->prepare('SELECT id FROM categorie WHERE id = ?');
        $checkCategorie->execute([$idCategorie]);

        if (!$checkCategorie->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Catégorie introuvable.'], 400);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE plat
             SET nom = ?, prix = ?, id_categorie = ?, descriptions = ?
             WHERE id = ? AND supprime_le IS NULL'
        );

        $stmt->execute([
            $nom,
            $prix,
            $idCategorie,
            $description !== '' ? $description : null,
            $id
        ]);

        $this->app->json(['success' => true, 'message' => 'Plat modifié avec succès.']);
    }

    // POST /plats/@id/photo
    // Remplace la photo d'un plat.
    public function updatePhoto(int $id): void
    {
        if (!$this->verifierAcces()) return;

        $check = $this->db->prepare(
            'SELECT id FROM plat WHERE id = ? AND supprime_le IS NULL'
        );
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Plat introuvable.'], 404);
            return;
        }

        try {
            $photoUrl = $this->enregistrerPhoto();

            if ($photoUrl === null) {
                $this->app->json(['success' => false, 'message' => 'Aucune photo reçue.'], 400);
                return;
            }

            $stmt = $this->db->prepare(
                'UPDATE plat SET photo_url = ? WHERE id = ?'
            );
            $stmt->execute([$photoUrl, $id]);

            $this->app->json([
                'success' => true,
                'message' => 'Photo mise à jour.',
                'photo_url' => $photoUrl
            ]);

        } catch (RuntimeException $e) {
            $this->app->json(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }

    // PUT /plats/@id/disponibilite
    public function updateDisponibilite(int $id): void
    {
        if (!$this->verifierAcces()) return;

        $data = $this->app->request()->data;
        $disponible = filter_var($data->disponible ?? null, FILTER_VALIDATE_INT);

        if (!in_array($disponible, [0, 1], true)) {
            $this->app->json([
                'success' => false,
                'message' => 'La disponibilité doit être 0 ou 1.'
            ], 400);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE plat
             SET disponible = ?
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$disponible, $id]);

        if ($stmt->rowCount() === 0) {
            $check = $this->db->prepare(
                'SELECT id FROM plat WHERE id = ? AND supprime_le IS NULL'
            );
            $check->execute([$id]);

            if (!$check->fetch()) {
                $this->app->json(['success' => false, 'message' => 'Plat introuvable.'], 404);
                return;
            }
        }

        $this->app->json([
            'success' => true,
            'message' => 'Disponibilité mise à jour.',
            'disponible' => $disponible
        ]);
    }

    // DELETE /plats/@id
    public function delete(int $id): void
    {
        if (!$this->verifierAcces()) return;

        $stmt = $this->db->prepare(
            'UPDATE plat
             SET supprime_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            $this->app->json(['success' => false, 'message' => 'Plat introuvable ou déjà supprimé.'], 404);
            return;
        }

        $this->app->json(['success' => true, 'message' => 'Plat supprimé avec succès.']);
    }
}