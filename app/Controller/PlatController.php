<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use PDOException;
use RuntimeException;
use App\Utils\UserRole;
use App\Utils\Journal;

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

    /**
     * Validation partagee createur/modification d'un plat.
     * Retourne les erreurs par champ (vide = valide).
     *
     * @param array<string,mixed> $plat
     * @return array<string,string>
     */
    private function erreursPlat(array $plat): array
    {
        $erreurs = [];
        $prix = filter_var($plat['prix'] ?? null, FILTER_VALIDATE_INT);
        $idCategorie = filter_var($plat['id_categorie'] ?? null, FILTER_VALIDATE_INT);
        $disponible = filter_var($plat['disponible'] ?? '1', FILTER_VALIDATE_INT);
        $nom = is_string($plat['nom'] ?? null) ? $plat['nom'] : '';
        $description = is_string($plat['descriptions'] ?? null) ? $plat['descriptions'] : '';

        if ($nom === '' || self::longueur($nom) > 100) {
            $erreurs['nom'] = 'Le nom du plat est obligatoire (100 caractères maximum).';
        }

        if ($prix === false || $prix <= 0) {
            $erreurs['prix'] = 'Le prix doit être un nombre entier supérieur à 0.';
        }

        if ($idCategorie === false || $idCategorie <= 0) {
            $erreurs['id_categorie'] = 'Choisissez une catégorie.';
        }

        if (self::longueur($description) > 255) {
            $erreurs['descriptions'] = 'La description doit contenir au plus 255 caractères.';
        }

        if (!in_array($disponible, [0, 1], true)) {
            $erreurs['disponible'] = 'La disponibilité doit être « disponible » ou « indisponible ».';
        }

        return $erreurs;
    }

    /**
     * @return array<int, array{id:int,libelle:string}>
     */
    private function obtenirCategories(): array
    {
        $stmt = $this->db->query('SELECT id, libelle FROM categorie WHERE supprime_le IS NULL ORDER BY libelle');
        if ($stmt === false) {
            throw new RuntimeException('Impossible de charger les catégories.');
        }

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function identifierRoute(string $id): ?int
    {
        $validatedId = filter_var($id, FILTER_VALIDATE_INT);

        return $validatedId !== false && $validatedId > 0 ? $validatedId : null;
    }

    /**
     * @param array<string,mixed> $plat
     * @param array<string,string> $erreurs
     */
    private function afficherFormulaire(bool $isEdit, array $plat, string $erreur = '', array $erreurs = []): void
    {
        $this->app->render('gestionnaire/plats/form', [
            'baseUrl' => $this->baseUrl(),
            'isEdit' => $isEdit,
            'plat' => $plat,
            'categories' => $this->obtenirCategories(),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'erreur' => $erreur,
            'erreurs' => $erreurs,
        ]);
    }

    public function pageIndex(): void
    {
        $request = $this->app->request();
        $rechercheValue = $request->query->q ?? null;
        $recherche = is_string($rechercheValue) ? trim($rechercheValue) : '';
        $idCategorie = filter_var($request->query->id_categorie ?? '', FILTER_VALIDATE_INT);
        $conditions = ['p.supprime_le IS NULL'];
        $params = [];

        $disponibleFiltre = $request->query->disponible ?? null;
        if ($disponibleFiltre === '0' || $disponibleFiltre === '1') {
            $conditions[] = 'p.disponible = ?';
            $params[] = (int) $disponibleFiltre;
        } else {
            $disponibleFiltre = '';
        }

        $stockBasFiltre = ($request->query->stock_bas ?? '') === '1';
        if ($stockBasFiltre) {
            $conditions[] = 'p.stock IS NOT NULL AND p.stock <= 5';
        }

        if ($recherche !== '') {
            $conditions[] = '(p.nom LIKE ? OR p.descriptions LIKE ?)';
            $params[] = '%' . $recherche . '%';
            $params[] = '%' . $recherche . '%';
        }

        if ($idCategorie !== false && $idCategorie > 0) {
            $conditions[] = 'p.id_categorie = ?';
            $params[] = $idCategorie;
        } else {
            $idCategorie = 0;
        }

        $stmt = $this->db->prepare(
            'SELECT p.id, p.nom, p.prix, p.id_categorie,
                    c.libelle AS categorie, p.descriptions, p.photo_url, p.disponible, p.stock
             FROM plat p
             INNER JOIN categorie c ON c.id = p.id_categorie
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY p.id DESC'
        );
        $stmt->execute($params);
        $statusValue = $request->query->status ?? null;
        $status = is_string($statusValue) ? $statusValue : '';
        $message = [
            'created' => 'Plat ajouté.',
            'updated' => 'Plat modifié.',
            'deleted' => 'Plat supprimé.',
            'missing' => 'Plat introuvable.',
            'deleted_definitif' => 'Plat supprimé définitivement.',
            'used' => 'Suppression définitive impossible : ce plat figure dans une commande.',
            'forbidden' => 'Suppression définitive réservée à l’administrateur.',
        ][$status] ?? '';

        $this->app->render('gestionnaire/plats/index', [
            'baseUrl' => $this->baseUrl(),
            'plats' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'categories' => $this->obtenirCategories(),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'estAdministrateur' => $this->estAdministrateur(),
            'recherche' => $recherche,
            'idCategorie' => $idCategorie,
            'disponibleFiltre' => $disponibleFiltre,
            'stockBasFiltre' => $stockBasFiltre,
            'message' => $message,
        ]);
    }

    public function pageCreate(): void
    {
        $this->afficherFormulaire(false, ['disponible' => 1]);
    }

    public function pageEdit(string $id): void
    {
        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->halt(404, 'Plat introuvable.');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT *
             FROM plat
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$validatedId]);
        $plat = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$plat) {
            $this->app->halt(404, 'Plat introuvable.');
            return;
        }

        $this->afficherFormulaire(true, $plat);
    }

    /**
     * Lit le champ stock optionnel du formulaire.
     * Absent = colonne non touchée ; vide = NULL (non suivi) ; sinon entier >= 0.
     *
     * @return array{present:bool,valeur:int|null,invalide:bool}
     */
    private function lireStock(mixed $brut, bool $present): array
    {
        if (!$present) {
            return ['present' => false, 'valeur' => null, 'invalide' => false];
        }

        $texte = trim((string) $brut);

        if ($texte === '') {
            return ['present' => true, 'valeur' => null, 'invalide' => false];
        }

        $valeur = filter_var($texte, FILTER_VALIDATE_INT);

        if ($valeur === false || $valeur < 0) {
            return ['present' => true, 'valeur' => null, 'invalide' => true];
        }

        return ['present' => true, 'valeur' => $valeur, 'invalide' => false];
    }

    public function pageStore(): void
    {
        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        $data = $this->app->request()->data;
        $nom = $data->nom ?? null;
        $description = $data->descriptions ?? null;
        $plat = [
            'nom' => is_string($nom) ? trim($nom) : '',
            'prix' => $data->prix ?? '',
            'id_categorie' => $data->id_categorie ?? '',
            'descriptions' => is_string($description) ? trim($description) : '',
            'disponible' => $data->disponible ?? '1',
            'stock' => $data->stock ?? '',
        ];
        $prix = filter_var($plat['prix'], FILTER_VALIDATE_INT);
        $idCategorie = filter_var($plat['id_categorie'], FILTER_VALIDATE_INT);
        $disponible = filter_var($plat['disponible'], FILTER_VALIDATE_INT);
        $stockInfo = $this->lireStock($data->stock ?? '', isset($data->stock));

        $erreurs = $this->erreursPlat($plat);

        if ($stockInfo['invalide']) {
            $erreurs['stock'] = 'Le stock doit être un entier positif ou rester vide (non suivi).';
        }

        if ($erreurs !== []) {
            $this->afficherFormulaire(false, $plat, '', $erreurs);
            return;
        }

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ? AND supprime_le IS NULL');
        $check->execute([$idCategorie]);

        if (!$check->fetch()) {
            $this->afficherFormulaire(false, $plat, '', [
                'id_categorie' => 'La catégorie sélectionnée est introuvable.',
            ]);
            return;
        }

        try {
            $photoUrl = $this->enregistrerPhoto();

            if ($stockInfo['present']) {
                $stmt = $this->db->prepare(
                    'INSERT INTO plat (nom, prix, id_categorie, descriptions, photo_url, disponible, stock)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $plat['nom'],
                    $prix,
                    $idCategorie,
                    $plat['descriptions'] !== '' ? $plat['descriptions'] : null,
                    $photoUrl,
                    $disponible,
                    $stockInfo['valeur'],
                ]);
            } else {
                $stmt = $this->db->prepare(
                    'INSERT INTO plat (nom, prix, id_categorie, descriptions, photo_url, disponible)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $plat['nom'],
                    $prix,
                    $idCategorie,
                    $plat['descriptions'] !== '' ? $plat['descriptions'] : null,
                    $photoUrl,
                    $disponible,
                ]);
            }
        } catch (PDOException $e) {
            $this->afficherFormulaire(false, $plat, 'Impossible d’enregistrer le plat.');
            return;
        } catch (RuntimeException $e) {
            $this->afficherFormulaire(false, $plat, '', ['photo' => $e->getMessage()]);
            return;
        }

        $this->app->redirect($this->baseUrl() . 'gestionnaire/plats?status=created');
    }

    public function pageUpdate(string $id): void
    {
        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->halt(404, 'Plat introuvable.');
            return;
        }

        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        $checkPlat = $this->db->prepare(
            'SELECT id FROM plat WHERE id = ? AND supprime_le IS NULL'
        );
        $checkPlat->execute([$validatedId]);

        if (!$checkPlat->fetch()) {
            $this->app->halt(404, 'Plat introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $nom = $data->nom ?? null;
        $description = $data->descriptions ?? null;
        $plat = [
            'id' => $validatedId,
            'nom' => is_string($nom) ? trim($nom) : '',
            'prix' => $data->prix ?? '',
            'id_categorie' => $data->id_categorie ?? '',
            'descriptions' => is_string($description) ? trim($description) : '',
            'disponible' => $data->disponible ?? '1',
            'stock' => $data->stock ?? '',
        ];
        $prix = filter_var($plat['prix'], FILTER_VALIDATE_INT);
        $idCategorie = filter_var($plat['id_categorie'], FILTER_VALIDATE_INT);
        $disponible = filter_var($plat['disponible'], FILTER_VALIDATE_INT);
        $stockInfo = $this->lireStock($data->stock ?? '', isset($data->stock));

        $erreurs = $this->erreursPlat($plat);

        if ($stockInfo['invalide']) {
            $erreurs['stock'] = 'Le stock doit être un entier positif ou rester vide (non suivi).';
        }

        if ($erreurs !== []) {
            $this->afficherFormulaire(true, $plat, '', $erreurs);
            return;
        }

        $checkCategorie = $this->db->prepare('SELECT id FROM categorie WHERE id = ? AND supprime_le IS NULL');
        $checkCategorie->execute([$idCategorie]);

        if (!$checkCategorie->fetch()) {
            $this->afficherFormulaire(true, $plat, '', [
                'id_categorie' => 'La catégorie sélectionnée est introuvable.',
            ]);
            return;
        }

        try {
            $photoUrl = $this->enregistrerPhoto();

            if ($stockInfo['present']) {
                $stmt = $this->db->prepare(
                    'UPDATE plat
                     SET nom = ?, prix = ?, id_categorie = ?, descriptions = ?, disponible = ?,
                         photo_url = COALESCE(?, photo_url), stock = ?
                     WHERE id = ? AND supprime_le IS NULL'
                );
                $stmt->execute([
                    $plat['nom'],
                    $prix,
                    $idCategorie,
                    $plat['descriptions'] !== '' ? $plat['descriptions'] : null,
                    $disponible,
                    $photoUrl,
                    $stockInfo['valeur'],
                    $validatedId,
                ]);
            } else {
                $stmt = $this->db->prepare(
                    'UPDATE plat
                     SET nom = ?, prix = ?, id_categorie = ?, descriptions = ?, disponible = ?,
                         photo_url = COALESCE(?, photo_url)
                     WHERE id = ? AND supprime_le IS NULL'
                );
                $stmt->execute([
                    $plat['nom'],
                    $prix,
                    $idCategorie,
                    $plat['descriptions'] !== '' ? $plat['descriptions'] : null,
                    $disponible,
                    $photoUrl,
                    $validatedId,
                ]);
            }
        } catch (PDOException $e) {
            $this->afficherFormulaire(true, $plat, 'Impossible de modifier le plat.');
            return;
        } catch (RuntimeException $e) {
            $this->afficherFormulaire(true, $plat, '', ['photo' => $e->getMessage()]);
            return;
        }

        (new Journal($this->db))->enregistrer(
            (int) $this->session->get('utilisateur_id'),
            'plat_modifie',
            'plat',
            $validatedId
        );
        $this->app->redirect($this->baseUrl() . 'gestionnaire/plats?status=updated');
    }

    /**
     * Suppression logique : supprime_le rempli, le plat disparait des listes,
     * du menu et des paniers. Les lignes de commandes passees sont conservees
     * (historique, prix_unitaire fige dans commande_ligne).
     */
    public function pageDelete(string $id): void
    {
        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->halt(404, 'Plat introuvable.');
            return;
        }

        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE plat SET supprime_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$validatedId]);

        if ($stmt->rowCount() > 0) {
            $this->retirerLesPlatsDesPaniers($validatedId);
            $status = 'deleted';
        } else {
            $status = 'missing';
        }

        $this->app->redirect($this->baseUrl() . 'gestionnaire/plats?status=' . $status);
    }

    /**
     * Suppression definitive : administrateur uniquement. Bloquee si le plat
     * figure dans une ligne de commande (historique preserve).
     */
    public function pageDeleteDefinitive(string $id): void
    {
        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->halt(404, 'Plat introuvable.');
            return;
        }

        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        if (!$this->estAdministrateur()) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/plats?status=forbidden');
            return;
        }

        $check = $this->db->prepare('SELECT id FROM plat WHERE id = ?');
        $check->execute([$validatedId]);

        if (!$check->fetch()) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/plats?status=missing');
            return;
        }

        if ($this->nombreLignesCommandeDuPlat($validatedId) > 0) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/plats?status=used');
            return;
        }

        $this->supprimerDefinitivementLePlat($validatedId);

        $this->app->redirect($this->baseUrl() . 'gestionnaire/plats?status=deleted_definitif');
    }

    private function retirerLesPlatsDesPaniers(int $idPlat): void
    {
        $stmt = $this->db->prepare('DELETE FROM panier_ligne WHERE id_plat = ?');
        $stmt->execute([$idPlat]);
    }

    private function nombreLignesCommandeDuPlat(int $idPlat): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM commande_ligne WHERE id_plat = ?');
        $stmt->execute([$idPlat]);

        return (int) $stmt->fetchColumn();
    }

    private function supprimerDefinitivementLePlat(int $idPlat): void
    {
        $this->db->beginTransaction();

        try {
            $this->retirerLesPlatsDesPaniers($idPlat);
            $stmt = $this->db->prepare('DELETE FROM plat WHERE id = ?');
            $stmt->execute([$idPlat]);
            $this->db->commit();
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Enregistre une photo et retourne son chemin public.
     * Champ attendu : photo
     */
    private function enregistrerPhoto(): ?string
    {
        $photo = $this->app->request()->files->photo ?? null;

        if ($photo === null) {
            return null;
        }

        if (!is_array($photo)) {
            throw new RuntimeException('Fichier envoyé invalide.');
        }

        $uploadError = $photo['error'] ?? null;
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($uploadError !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erreur lors de l’envoi de la photo.');
        }

        $temporaryPath = $photo['tmp_name'] ?? null;
        $fileSize = filter_var($photo['size'] ?? null, FILTER_VALIDATE_INT);

        if (!is_string($temporaryPath) || $temporaryPath === '' || $fileSize === false) {
            throw new RuntimeException('Fichier envoyé invalide.');
        }

        if ($fileSize > 5 * 1024 * 1024) {
            throw new RuntimeException('La photo ne doit pas dépasser 5 Mo.');
        }

        if (!is_uploaded_file($temporaryPath)) {
            throw new RuntimeException('Fichier envoyé invalide.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($temporaryPath);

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

        if (!move_uploaded_file($temporaryPath, $dossier . '/' . $nomFichier)) {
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
        if ($stmt === false) {
            throw new RuntimeException('Impossible de charger les plats.');
        }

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
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

        $data = $this->app->request()->data;

        $nom = trim((string) ($data->nom ?? ''));
        $prix = filter_var($data->prix ?? null, FILTER_VALIDATE_INT);
        $idCategorie = filter_var($data->id_categorie ?? null, FILTER_VALIDATE_INT);
        $description = trim((string) ($data->descriptions ?? ''));

        $erreurs = $this->erreursPlat([
            'nom' => $nom,
            'prix' => $prix,
            'id_categorie' => $idCategorie,
            'descriptions' => $description,
        ]);

        if ($erreurs !== []) {
            $this->app->json([
                'success' => false,
                'message' => 'Nom, prix positif et catégorie valide sont obligatoires.',
                'erreurs' => $erreurs,
            ], 400);
            return;
        }

        $check = $this->db->prepare('SELECT id FROM categorie WHERE id = ? AND supprime_le IS NULL');
        $check->execute([$idCategorie]);

        if (!$check->fetch()) {
            $this->app->json([
                'success' => false,
                'message' => 'Catégorie introuvable.',
                'erreurs' => ['id_categorie' => 'La catégorie sélectionnée est introuvable.'],
            ], 400);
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

        } catch (PDOException $e) {
            $this->app->json(['success' => false, 'message' => 'Erreur lors de l’ajout du plat.'], 409);
        } catch (RuntimeException $e) {
            $this->app->json([
                'success' => false,
                'message' => $e->getMessage(),
                'erreurs' => ['photo' => $e->getMessage()],
            ], 400);
        }
    }

    // PUT /plats/@id
    // Modifie les informations du plat, sans changer sa photo.
    public function update(int $id): void
    {
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

        $data = $this->app->request()->data;

        $nom = trim((string) ($data->nom ?? ''));
        $prix = filter_var($data->prix ?? null, FILTER_VALIDATE_INT);
        $idCategorie = filter_var($data->id_categorie ?? null, FILTER_VALIDATE_INT);
        $description = trim((string) ($data->descriptions ?? ''));

        $erreurs = $this->erreursPlat([
            'nom' => $nom,
            'prix' => $prix,
            'id_categorie' => $idCategorie,
            'descriptions' => $description,
        ]);

        if ($erreurs !== []) {
            $this->app->json([
                'success' => false,
                'message' => 'Informations du plat invalides.',
                'erreurs' => $erreurs,
            ], 400);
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

        $checkCategorie = $this->db->prepare('SELECT id FROM categorie WHERE id = ? AND supprime_le IS NULL');
        $checkCategorie->execute([$idCategorie]);

        if (!$checkCategorie->fetch()) {
            $this->app->json([
                'success' => false,
                'message' => 'Catégorie introuvable.',
                'erreurs' => ['id_categorie' => 'La catégorie sélectionnée est introuvable.'],
            ], 400);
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

        (new Journal($this->db))->enregistrer(
            (int) $this->session->get('utilisateur_id'),
            'plat_modifie',
            'plat',
            $id
        );
        $this->app->json(['success' => true, 'message' => 'Plat modifié avec succès.']);
    }

    // POST /plats/@id/photo
    // Remplace la photo d'un plat.
    public function updatePhoto(int $id): void
    {
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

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
            $this->app->json([
                'success' => false,
                'message' => $e->getMessage(),
                'erreurs' => ['photo' => $e->getMessage()],
            ], 400);
        }
    }

    // PUT /plats/@id/disponibilite
    public function updateDisponibilite(string $id): void
    {
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

        $validatedId = $this->identifierRoute($id);
        if ($validatedId === null) {
            $this->app->json(['success' => false, 'message' => 'Plat introuvable.'], 404);
            return;
        }

        $data = $this->app->request()->data;
        $disponible = filter_var($data->disponible ?? null, FILTER_VALIDATE_INT);

        if (!in_array($disponible, [0, 1], true)) {
            $this->repondreErreurs(['disponible' => 'La disponibilité doit être 0 ou 1.']);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE plat
             SET disponible = ?
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$disponible, $validatedId]);

        if ($stmt->rowCount() === 0) {
            $check = $this->db->prepare(
                'SELECT id FROM plat WHERE id = ? AND supprime_le IS NULL'
            );
            $check->execute([$validatedId]);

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
        if (!$this->verifierAcces(true) || !$this->verifierJetonCsrfApi()) return;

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

        $this->retirerLesPlatsDesPaniers($id);

        $this->app->json(['success' => true, 'message' => 'Plat supprimé avec succès.']);
    }

    // DELETE /plats/@id/definitif : administrateur uniquement, bloque si le
    // plat figure dans une ligne de commande (historique preserve).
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

        $check = $this->db->prepare('SELECT id FROM plat WHERE id = ?');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Plat introuvable.'], 404);
            return;
        }

        if ($this->nombreLignesCommandeDuPlat($id) > 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Suppression définitive impossible : ce plat figure dans une commande.'
            ], 409);
            return;
        }

        try {
            $this->supprimerDefinitivementLePlat($id);
        } catch (PDOException $e) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer définitivement ce plat.'
            ], 409);
            return;
        }

        $this->app->json(['success' => true, 'message' => 'Plat supprimé définitivement.']);
    }
}
