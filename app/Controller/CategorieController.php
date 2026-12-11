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

    private function estAdministrateur(): bool
    {
        return UserRole::isAdmin((int) $this->session->get('utilisateur_role'));
    }

    private static function longueur(string $valeur): int
    {
        return function_exists('mb_strlen') ? mb_strlen($valeur) : strlen($valeur);
    }

    /**
     * Reponse JSON d'erreur de validation : `message` = premier message
     * (compatibilite), `erreurs` = champ => message affiche pres du champ.
     *
     * @param array<string,string> $erreurs
     */
    private function repondreErreurs(array $erreurs, int $status = 400): void
    {
        $premier = reset($erreurs);

        $this->app->json([
            'success' => false,
            'message' => $premier !== false ? $premier : 'Données invalides.',
            'erreurs' => $erreurs,
        ], $status);
    }

    private function identifierRoute(string $id): ?int
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);

        return $validatedId !== false && $validatedId > 0 ? $validatedId : null;
    }

    /**
     * @param array<string,mixed> $categorie
     * @param array<string,string> $erreurs
     */
    private function afficherFormulaire(bool $isEdit, array $categorie, string $erreur = '', array $erreurs = []): void
    {
        $this->app->render('gestionnaire/categories/form', [
            'baseUrl' => $this->baseUrl(),
            'isEdit' => $isEdit,
            'categorie' => $categorie,
            'csrfToken' => $this->obtenirJetonCsrf(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'erreur' => $erreur,
            'erreurs' => $erreurs,
        ]);
    }

    public function pageIndex(): void
    {
        $stmt = $this->db->query(
            'SELECT c.id, c.libelle, COUNT(p.id) AS nombre_plats
             FROM categorie c
             LEFT JOIN plat p ON p.id_categorie = c.id AND p.supprime_le IS NULL
             WHERE c.supprime_le IS NULL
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
            'deleted_definitif' => 'Catégorie supprimée définitivement.',
            'forbidden' => 'Suppression définitive réservée à l’administrateur.',
        ][$status] ?? '';

        $this->app->render('gestionnaire/categories/index', [
            'baseUrl' => $this->baseUrl(),
            'categories' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'estAdministrateur' => $this->estAdministrateur(),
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

        $stmt = $this->db->prepare('SELECT id, libelle FROM categorie WHERE id = ? AND supprime_le IS NULL');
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

        if ($libelle === '' || self::longueur($libelle) > 50) {
            $this->afficherFormulaire(false, ['libelle' => $libelle], '', [
                'libelle' => 'Le nom de la catégorie doit contenir de 1 à 50 caractères.',
            ]);
            return;
        }

        try {
            $stmt = $this->db->prepare('INSERT INTO categorie (libelle) VALUES (?)');
            $stmt->execute([$libelle]);
        } catch (PDOException $e) {
            $this->afficherFormulaire(false, ['libelle' => $libelle], '', [
                'libelle' => 'Cette catégorie existe déjà ou ne peut pas être enregistrée.',
            ]);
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

        if ($libelle === '' || self::longueur($libelle) > 50) {
            $this->afficherFormulaire(true, $categorie, '', [
                'libelle' => 'Le nom de la catégorie doit contenir de 1 à 50 caractères.',
            ]);
            return;
        }

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ? AND supprime_le IS NULL');
        $check->execute([$validatedId]);

        if (!$check->fetch()) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        try {
            $stmt = $this->db->prepare('UPDATE categorie SET libelle = ? WHERE id = ? AND supprime_le IS NULL');
            $stmt->execute([$libelle, $validatedId]);
        } catch (PDOException $e) {
            $this->afficherFormulaire(true, $categorie, '', [
                'libelle' => 'Ce nom de catégorie est déjà utilisé.',
            ]);
            return;
        }

        $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=updated');
    }

    /**
     * Suppression logique : remplit supprime_le (deleted_at), la ligne reste
     * en base. Bloquee tant qu'un plat actif utilise la categorie.
     */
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

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ? AND supprime_le IS NULL');
        $check->execute([$validatedId]);

        if (!$check->fetch()) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=missing');
            return;
        }

        if ($this->categorieUtiliseeParUnPlatActif($validatedId)) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=used');
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE categorie SET supprime_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$validatedId]);

        $status = $stmt->rowCount() > 0 ? 'deleted' : 'missing';
        $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=' . $status);
    }

    /**
     * Suppression definitive : reservee a l'administrateur, sur une categorie
     * active ou deja supprimee logiquement, seulement si aucun plat (meme
     * supprime) ne la reference encore.
     */
    public function pageDeleteDefinitive(string $id): void
    {
        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->halt(404, 'Catégorie introuvable.');
            return;
        }

        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        if (!$this->estAdministrateur()) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=forbidden');
            return;
        }

        $check = $this->db->prepare('SELECT supprime_le FROM categorie WHERE id = ?');
        $check->execute([$validatedId]);
        $supprimeLe = $check->fetchColumn();

        if ($supprimeLe === false) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=missing');
            return;
        }

        if ($this->nombrePlatsDeLaCategorie($validatedId) > 0) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=used');
            return;
        }

        $stmt = $this->db->prepare('DELETE FROM categorie WHERE id = ?');
        $stmt->execute([$validatedId]);

        $this->app->redirect($this->baseUrl() . 'gestionnaire/categories?status=deleted_definitif');
    }

    private function categorieUtiliseeParUnPlatActif(int $idCategorie): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM plat WHERE id_categorie = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$idCategorie]);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function nombrePlatsDeLaCategorie(int $idCategorie): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM plat WHERE id_categorie = ?');
        $stmt->execute([$idCategorie]);

        return (int) $stmt->fetchColumn();
    }

    // GET /categories
    public function index(): void
    {
        if (!$this->verifierAcces()) return;

        $stmt = $this->db->query(
            'SELECT id, libelle FROM categorie WHERE supprime_le IS NULL ORDER BY libelle'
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
            'SELECT id, libelle FROM categorie WHERE id = ? AND supprime_le IS NULL'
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

        if ($libelle === '' || self::longueur($libelle) > 50) {
            $this->repondreErreurs(['libelle' => 'Le libellé est obligatoire (50 caractères maximum).']);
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

        if ($libelle === '' || self::longueur($libelle) > 50) {
            $this->repondreErreurs(['libelle' => 'Le libellé est obligatoire (50 caractères maximum).']);
            return;
        }

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ? AND supprime_le IS NULL');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Catégorie introuvable.'], 404);
            return;
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE categorie SET libelle = ? WHERE id = ? AND supprime_le IS NULL'
            );
            $stmt->execute([$libelle, $id]);

            $this->app->json(['success' => true, 'message' => 'Catégorie modifiée.']);
        } catch (PDOException $e) {
            $this->app->json(['success' => false, 'message' => 'Ce libellé existe déjà.'], 409);
        }
    }

    // DELETE /categories/@id : suppression logique (supprime_le / deleted_at).
    public function delete(int $id): void
    {
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ? AND supprime_le IS NULL');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Catégorie introuvable.'], 404);
            return;
        }

        if ($this->categorieUtiliseeParUnPlatActif($id)) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer cette catégorie : elle est utilisée par un plat actif.'
            ], 409);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE categorie SET supprime_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$id]);

        $this->app->json(['success' => true, 'message' => 'Catégorie supprimée.']);
    }

    // DELETE /categories/@id/definitif : administrateur uniquement, sur une
    // categorie deja supprimee logiquement et sans aucun plat reference.
    public function deleteDefinitive(int $id): void
    {
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

        if (!$this->estAdministrateur()) {
            $this->app->json([
                'success' => false,
                'message' => 'Suppression définitive réservée à l’administrateur.'
            ], 403);
            return;
        }

        $check = $this->db->prepare('SELECT supprime_le FROM categorie WHERE id = ?');
        $check->execute([$id]);
        $supprimeLe = $check->fetchColumn();

        if ($supprimeLe === false) {
            $this->app->json(['success' => false, 'message' => 'Catégorie introuvable.'], 404);
            return;
        }

        if ($this->nombrePlatsDeLaCategorie($id) > 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Suppression définitive impossible : des plats référencent encore cette catégorie.'
            ], 409);
            return;
        }

        try {
            $stmt = $this->db->prepare('DELETE FROM categorie WHERE id = ?');
            $stmt->execute([$id]);

            $this->app->json(['success' => true, 'message' => 'Catégorie supprimée définitivement.']);
        } catch (PDOException $e) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer définitivement cette catégorie.'
            ], 409);
        }
    }
}