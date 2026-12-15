<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use PDOException;
use App\Utils\Journal;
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

    private function estAdministrateur(): bool
    {
        return UserRole::isAdmin((int) $this->session->get('utilisateur_role'));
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

    /**
     * Paramètres de liste partagés (JSON + page) : recherche, tri, pagination.
     *
     * @return array{conditions:list<string>,params:list<string>,tri:string,triSql:string,page:int,parPage:int,recherche:string}
     */
    private function parametresListe(): array
    {
        $requete = $this->app->request()->query;
        $recherche = is_string($requete->q ?? null) ? trim($requete->q) : '';
        $tri = is_string($requete->tri ?? null) ? $requete->tri : '';

        $trisAutorises = [
            '' => 'ORDER BY id DESC',
            'dateDesc' => 'ORDER BY id DESC',
            'dateAsc' => 'ORDER BY id ASC',
            'nomAsc' => 'ORDER BY nom ASC, id DESC',
            'nomDesc' => 'ORDER BY nom DESC, id DESC',
        ];

        if (!isset($trisAutorises[$tri])) {
            $tri = '';
        }

        $parPage = filter_var($requete->par_page ?? 20, FILTER_VALIDATE_INT);
        $parPage = in_array($parPage, [10, 20, 50], true) ? $parPage : 20;
        $page = filter_var($requete->page ?? 1, FILTER_VALIDATE_INT);
        $page = is_int($page) && $page > 0 ? $page : 1;

        $conditions = ['supprime_le IS NULL'];
        $params = [];

        if ($recherche !== '') {
            $conditions[] = '(nom LIKE ? OR telephone LIKE ? OR email LIKE ?)';
            $motif = '%' . $recherche . '%';
            $params[] = $motif;
            $params[] = $motif;
            $params[] = $motif;
        }

        return [
            'conditions' => $conditions,
            'params' => $params,
            'tri' => $tri,
            'triSql' => $trisAutorises[$tri],
            'page' => $page,
            'parPage' => $parPage,
            'recherche' => $recherche,
        ];
    }

    private function verifierJetonCsrfApi(): bool
    {
        $token = \flight\net\Request::getHeader('X-CSRF-Token');
        $expected = $this->session->get('catalogue_csrf_token');

        if (is_string($expected) && $expected !== '' && hash_equals($expected, $token)) {
            return true;
        }

        $this->app->json(['success' => false, 'message' => 'Jeton CSRF invalide.'], 403);
        return false;
    }

    private static function longueur(string $valeur): int
    {
        return function_exists('mb_strlen') ? mb_strlen($valeur) : strlen($valeur);
    }

    /**
     * @return array<string,string> erreurs par champ (vide = valide)
     */
    private function erreursClient(string $nom, string $telephone, string $email, string $adresse): array
    {
        $erreurs = [];

        if ($nom === '') {
            $erreurs['nom'] = 'Le nom du client est obligatoire.';
        } elseif (self::longueur($nom) > 100) {
            $erreurs['nom'] = 'Le nom du client doit contenir au plus 100 caractères.';
        }

        if (
            $telephone !== ''
            && (self::longueur($telephone) > 30 || !preg_match('/^[0-9+().\s-]+$/u', $telephone))
        ) {
            $erreurs['telephone'] = 'Le numéro de téléphone est invalide (30 caractères maximum).';
        }

        if (
            $email !== ''
            && (self::longueur($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))
        ) {
            $erreurs['email'] = 'Adresse email invalide.';
        }

        if (self::longueur($adresse) > 255) {
            $erreurs['adresse'] = 'L’adresse doit contenir au plus 255 caractères.';
        }

        return $erreurs;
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
     * GET /clients
     * Liste tous les clients actifs.
     */
    public function index(): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $liste = $this->parametresListe();
        $where = implode(' AND ', $liste['conditions']);

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM client WHERE ' . $where);
        $countStmt->execute($liste['params']);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $liste['parPage']));
        $page = min($liste['page'], $pages);

        $stmt = $this->db->prepare(
            'SELECT * FROM client WHERE ' . $where . ' ' . $liste['triSql'] . ' LIMIT ? OFFSET ?'
        );
        foreach ($liste['params'] as $position => $valeur) {
            $stmt->bindValue($position + 1, $valeur);
        }
        $stmt->bindValue(count($liste['params']) + 1, $liste['parPage'], PDO::PARAM_INT);
        $stmt->bindValue(count($liste['params']) + 2, ($page - 1) * $liste['parPage'], PDO::PARAM_INT);
        $stmt->execute();

        $this->app->json([
            'success' => true,
            'clients' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'par_page' => $liste['parPage'],
        ]);
    }

    /**
     * GET /gestionnaire/clients
     * Affiche les clients actifs dans l'espace gestionnaire.
     */
    public function pageIndex(): void
    {
        $liste = $this->parametresListe();
        $where = implode(' AND ', $liste['conditions']);

        $countStmt = $this->db->prepare('SELECT COUNT(*) FROM client WHERE ' . $where);
        $countStmt->execute($liste['params']);
        $total = (int) $countStmt->fetchColumn();
        $pages = max(1, (int) ceil($total / $liste['parPage']));
        $page = min($liste['page'], $pages);

        $stmt = $this->db->prepare(
            'SELECT id, nom, telephone, email, adresse, cree_le
             FROM client WHERE ' . $where . ' ' . $liste['triSql'] . ' LIMIT ? OFFSET ?'
        );
        foreach ($liste['params'] as $position => $valeur) {
            $stmt->bindValue($position + 1, $valeur);
        }
        $stmt->bindValue(count($liste['params']) + 1, $liste['parPage'], PDO::PARAM_INT);
        $stmt->bindValue(count($liste['params']) + 2, ($page - 1) * $liste['parPage'], PDO::PARAM_INT);
        $stmt->execute();

        $this->app->render('gestionnaire/clients/index', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'activePage' => 'clients',
            'clients' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'recherche' => $liste['recherche'],
            'tri' => $liste['tri'],
            'page' => $page,
            'pages' => $pages,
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
        if (!$this->verifierAcces() || !$this->verifierJetonCsrfApi()) {
            return;
        }

        $data = $this->app->request()->data;

        $nom = trim((string) ($data->nom ?? ''));

        $telephone = trim((string) ($data->telephone ?? ''));
        $email = trim((string) ($data->email ?? ''));
        $adresse = trim((string) ($data->adresse ?? ''));

        $erreurs = $this->erreursClient($nom, $telephone, $email, $adresse);

        if ($erreurs !== []) {
            $this->repondreErreurs($erreurs);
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
                'message' => 'Impossible d’ajouter le client. Vérifiez notamment son numéro de téléphone.',
                'erreurs' => ['telephone' => 'Ce numéro de téléphone est peut-être déjà utilisé.']
            ], 409);
        }
    }

    /**
     * PUT /clients/@id
     * Modifie un client.
     */
    public function update(int $id): void
    {
        if (!$this->verifierAcces() || !$this->verifierJetonCsrfApi()) {
            return;
        }

        $data = $this->app->request()->data;

        $nom = trim((string) ($data->nom ?? ''));

        $telephone = trim((string) ($data->telephone ?? ''));
        $email = trim((string) ($data->email ?? ''));
        $adresse = trim((string) ($data->adresse ?? ''));

        $erreurs = $this->erreursClient($nom, $telephone, $email, $adresse);

        if ($erreurs !== []) {
            $this->repondreErreurs($erreurs);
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
                'message' => 'Impossible de modifier le client. Vérifiez notamment son numéro de téléphone.',
                'erreurs' => ['telephone' => 'Ce numéro de téléphone est peut-être déjà utilisé.']
            ], 409);
        }
    }

    /**
     * DELETE /clients/@id
     * Effectue une suppression logique (supprime_le / deleted_at).
     * Bloquee tant que le client possede une commande non supprimee :
     * les commandes sont l'historique commercial du client. Les lignes
     * de panier (donnees temporaires) sont retirees.
     */
    public function delete(int $id): void
    {
        if (!$this->verifierAcces() || !$this->verifierJetonCsrfApi()) {
            return;
        }

        $check = $this->db->prepare(
            'SELECT COUNT(*) FROM commande WHERE id_client = ? AND supprime_le IS NULL'
        );
        $check->execute([$id]);

        if ((int) $check->fetchColumn() > 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer ce client : il possède des commandes.'
            ], 409);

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

        $panier = $this->db->prepare('DELETE FROM panier_ligne WHERE id_client = ?');
        $panier->execute([$id]);

        (new Journal($this->db))->enregistrer(
            (int) $this->session->get('utilisateur_id'),
            'client_supprime',
            'client',
            $id
        );

        $this->app->json([
            'success' => true,
            'message' => 'Client supprimé avec succès.'
        ]);
    }

    /**
     * DELETE /clients/@id/definitif
     * Suppression definitive : administrateur uniquement, et seulement si
     * le client n'a jamais passe de commande (meme supprimee logiquement).
     */
    public function deleteDefinitive(int $id): void
    {
        if (!$this->verifierAcces() || !$this->verifierJetonCsrfApi()) {
            return;
        }

        if (!$this->estAdministrateur()) {
            $this->app->json([
                'success' => false,
                'message' => 'Suppression définitive réservée à l’administrateur.'
            ], 403);

            return;
        }

        $check = $this->db->prepare('SELECT id FROM client WHERE id = ?');
        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json([
                'success' => false,
                'message' => 'Client introuvable.'
            ], 404);

            return;
        }

        $commandes = $this->db->prepare('SELECT COUNT(*) FROM commande WHERE id_client = ?');
        $commandes->execute([$id]);

        if ((int) $commandes->fetchColumn() > 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Suppression définitive impossible : ce client possède des commandes.'
            ], 409);

            return;
        }

        $this->db->beginTransaction();

        try {
            $lignes = $this->db->prepare('DELETE FROM panier_ligne WHERE id_client = ?');
            $lignes->execute([$id]);

            $panier = $this->db->prepare('DELETE FROM panier WHERE id_client = ?');
            $panier->execute([$id]);

            $stmt = $this->db->prepare('DELETE FROM client WHERE id = ?');
            $stmt->execute([$id]);

            $this->db->commit();
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer définitivement ce client.'
            ], 409);

            return;
        }

        (new Journal($this->db))->enregistrer(
            (int) $this->session->get('utilisateur_id'),
            'client_supprime_definitivement',
            'client',
            $id
        );

        $this->app->json([
            'success' => true,
            'message' => 'Client supprimé définitivement.'
        ]);
    }
}
