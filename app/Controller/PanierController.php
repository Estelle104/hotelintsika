<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use App\Utils\UserRole;

class PanierController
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

    private function obtenirJetonCsrf(): string
    {
        $token = $this->session->get('commande_csrf_token');

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('commande_csrf_token', $token);
        }

        return $token;
    }

    private function verifierJetonCsrf(): bool
    {
        $token = \flight\net\Request::getHeader('X-CSRF-Token');
        $expected = $this->session->get('commande_csrf_token');

        if (is_string($expected) && $expected !== '' && hash_equals($expected, $token)) {
            return true;
        }

        $this->app->json([
            'success' => false,
            'message' => 'Jeton CSRF invalide.'
        ], 403);

        return false;
    }

    private function baseUrl(): string
    {
        return (string) $this->app->get('flight.base_url');
    }

    /**
     * Récupère l'identifiant du client connecté.
     */
    private function getClientId(): ?int
    {
        $utilisateurId = $this->session->get('utilisateur_id');

        if (!$utilisateurId) {
            $this->app->json([
                'success' => false,
                'message' => 'Veuillez vous connecter.'
            ], 401);

            return null;
        }

        if ((int) $this->session->get('utilisateur_role') !== UserRole::CLIENT) {
            $this->app->json([
                'success' => false,
                'message' => 'Seuls les clients peuvent accéder au panier.'
            ], 403);

            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT id FROM client WHERE id_utilisateur = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$utilisateurId]);

        $clientId = $stmt->fetchColumn();

        if (!$clientId) {
            $this->app->json([
                'success' => false,
                'message' => 'Aucun profil client associé à cet utilisateur.'
            ], 403);

            return null;
        }

        return (int) $clientId;
    }

    public function pageMenu(): void
    {
        if ($this->getClientId() === null) {
            return;
        }

        $stmt = $this->db->query(
            'SELECT p.id, p.nom, p.prix, p.descriptions, p.photo_url, c.libelle AS categorie
             FROM plat p
             INNER JOIN categorie c ON c.id = p.id_categorie
             WHERE p.disponible = 1 AND p.supprime_le IS NULL
             ORDER BY c.libelle, p.nom'
        );

        if ($stmt === false) {
            throw new \RuntimeException('Impossible de charger le menu.');
        }

        $this->app->render('client/menu', [
            'baseUrl' => $this->baseUrl(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'plats' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'csrfToken' => $this->obtenirJetonCsrf(),
        ]);
    }

    public function pagePanier(): void
    {
        $clientId = $this->getClientId();

        if ($clientId === null) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT
                p.id AS id_plat,
                p.nom,
                p.prix,
                p.photo_url,
                p.disponible,
                pl.quantite,
                (p.prix * pl.quantite) AS sous_total
             FROM panier_ligne pl
             INNER JOIN plat p ON p.id = pl.id_plat
             WHERE pl.id_client = ? AND p.supprime_le IS NULL
             ORDER BY p.nom'
        );
        $stmt->execute([$clientId]);
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total = 0;

        foreach ($lignes as $ligne) {
            $total += (int) $ligne['sous_total'];
        }

        $this->app->render('client/panier', [
            'baseUrl' => $this->baseUrl(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'lignes' => $lignes,
            'montantTotal' => $total,
            'csrfToken' => $this->obtenirJetonCsrf(),
            'status' => $this->app->request()->query->status ?? '',
        ]);
    }

    /**
     * GET /panier
     * Affiche le panier du client.
     */
    public function index(): void
    {
        $clientId = $this->getClientId();

        if ($clientId === null) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT
                p.id AS id_plat,
                p.nom,
                p.prix,
                p.photo_url,
                p.disponible,
                pl.quantite,
                (p.prix * pl.quantite) AS sous_total
             FROM panier_ligne pl
             INNER JOIN plat p ON p.id = pl.id_plat
             WHERE pl.id_client = ?
               AND p.supprime_le IS NULL
             ORDER BY p.nom'
        );

        $stmt->execute([$clientId]);

        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $total = 0;

        foreach ($lignes as $ligne) {
            $total += (int) $ligne['sous_total'];
        }

        $this->app->json([
            'success' => true,
            'lignes' => $lignes,
            'nombre_articles' => count($lignes),
            'montant_total' => $total
        ]);
    }

    /**
     * POST /panier/lignes
     * Ajoute un plat au panier.
     */
    public function ajouter(): void
    {
        $clientId = $this->getClientId();

        if ($clientId === null) {
            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $data = $this->app->request()->data;

        $idPlat = filter_var($data->id_plat ?? null, FILTER_VALIDATE_INT);
        $quantite = filter_var($data->quantite ?? 1, FILTER_VALIDATE_INT);

        /** @var array<string,string> $erreursAjout */
        $erreursAjout = [];

        if ($idPlat === false || $idPlat <= 0) {
            $erreursAjout['id_plat'] = 'Identifiant du plat invalide.';
        }

        if ($quantite === false || $quantite <= 0 || $quantite > 1000) {
            $erreursAjout['quantite'] = 'La quantité doit être comprise entre 1 et 1000.';
        }

        if ($erreursAjout !== []) {
            $this->app->json([
                'success' => false,
                'message' => 'Identifiant du plat ou quantité invalide.',
                'erreurs' => $erreursAjout
            ], 400);

            return;
        }

        $check = $this->db->prepare(
            'SELECT id FROM plat
             WHERE id = ?
               AND disponible = 1
               AND supprime_le IS NULL'
        );

        $check->execute([$idPlat]);

        if (!$check->fetch()) {
            $this->app->json([
                'success' => false,
                'message' => 'Plat introuvable ou indisponible.'
            ], 404);

            return;
        }

        $this->db->beginTransaction();

        try {
            $panier = $this->db->prepare(
                'INSERT OR IGNORE INTO panier (id_client) VALUES (?)'
            );
            $panier->execute([$clientId]);

            $stmt = $this->db->prepare(
                'INSERT INTO panier_ligne (id_client, id_plat, quantite)
                 VALUES (?, ?, ?)
                 ON CONFLICT(id_client, id_plat)
                 DO UPDATE SET quantite = panier_ligne.quantite + excluded.quantite'
            );

            $stmt->execute([$clientId, $idPlat, $quantite]);

            $this->db->commit();

            $this->app->json([
                'success' => true,
                'message' => 'Plat ajouté au panier.'
            ], 201);

        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->app->json([
                'success' => false,
                'message' => 'Erreur lors de l’ajout au panier.'
            ], 500);
        }
    }

    /**
     * PUT /panier/lignes/@idPlat
     * Modifie la quantité d'un plat.
     */
    public function modifier(string $idPlat): void
    {
        $idPlat = filter_var($idPlat, FILTER_VALIDATE_INT);
        if ($idPlat === false || $idPlat <= 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Identifiant du plat invalide.'
            ], 400);
            return;
        }

        $clientId = $this->getClientId();

        if ($clientId === null) {
            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $data = $this->app->request()->data;
        $quantite = filter_var($data->quantite ?? null, FILTER_VALIDATE_INT);

        if ($quantite === false || $quantite <= 0 || $quantite > 1000) {
            $this->app->json([
                'success' => false,
                'message' => 'La quantité doit être supérieure à zéro.',
                'erreurs' => ['quantite' => 'La quantité doit être comprise entre 1 et 1000.']
            ], 400);

            return;
        }

        $check = $this->db->prepare(
            'SELECT id FROM plat
             WHERE id = ? AND disponible = 1 AND supprime_le IS NULL'
        );
        $check->execute([$idPlat]);

        if (!$check->fetch()) {
            $this->app->json([
                'success' => false,
                'message' => 'Plat introuvable ou indisponible.'
            ], 404);

            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE panier_ligne
             SET quantite = ?
             WHERE id_client = ? AND id_plat = ?'
        );

        $stmt->execute([$quantite, $clientId, $idPlat]);

        if ($stmt->rowCount() === 0) {
            $check = $this->db->prepare(
                'SELECT id_plat FROM panier_ligne
                 WHERE id_client = ? AND id_plat = ?'
            );
            $check->execute([$clientId, $idPlat]);

            if (!$check->fetch()) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Ce plat ne figure pas dans votre panier.'
                ], 404);

                return;
            }
        }

        $this->app->json([
            'success' => true,
            'message' => 'Quantité mise à jour.'
        ]);
    }

    /**
     * DELETE /panier/lignes/@idPlat
     * Retire un plat du panier.
     */
    public function retirer(string $idPlat): void
    {
        $idPlat = filter_var($idPlat, FILTER_VALIDATE_INT);
        if ($idPlat === false || $idPlat <= 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Identifiant du plat invalide.'
            ], 400);
            return;
        }

        $clientId = $this->getClientId();

        if ($clientId === null) {
            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $stmt = $this->db->prepare(
            'DELETE FROM panier_ligne
             WHERE id_client = ? AND id_plat = ?'
        );

        $stmt->execute([$clientId, $idPlat]);

        if ($stmt->rowCount() === 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Ce plat ne figure pas dans votre panier.'
            ], 404);

            return;
        }

        $this->app->json([
            'success' => true,
            'message' => 'Plat retiré du panier.'
        ]);
    }

    /**
     * DELETE /panier
     * Vide le panier.
     */
    public function vider(): void
    {
        $clientId = $this->getClientId();

        if ($clientId === null) {
            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $stmt = $this->db->prepare(
            'DELETE FROM panier_ligne WHERE id_client = ?'
        );

        $stmt->execute([$clientId]);

        $this->app->json([
            'success' => true,
            'message' => 'Votre panier a été vidé.'
        ]);
    }
}