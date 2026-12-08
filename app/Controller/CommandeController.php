<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use Throwable;
use App\Utils\UserRole;
use RuntimeException;

class CommandeController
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

    /**
     * Vérifie si l'utilisateur est connecté.
     */
    private function utilisateurConnecte(): ?int
    {
        $id = $this->session->get('utilisateur_id');

        if (!$id) {
            $this->app->json([
                'success' => false,
                'message' => 'Veuillez vous connecter.'
            ], 401);

            return null;
        }

        return (int) $id;
    }

    /**
     * Vérifie les rôles autorisés : ADMIN et GESTIONNAIRE.
     */
    private function estGestionnaire(): bool
    {
        $role = $this->session->get('utilisateur_role');

        return UserRole::isManagerOrAdmin((int) $role);
    }

    private function estClient(): bool
    {
        return (int) $this->session->get('utilisateur_role') === UserRole::CLIENT;
    }

    /**
     * Récupère le client associé à l'utilisateur connecté.
     */
    private function getClientId(int $utilisateurId): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM client
             WHERE id_utilisateur = ? AND supprime_le IS NULL'
        );

        $stmt->execute([$utilisateurId]);

        $id = $stmt->fetchColumn();

        return $id ? (int) $id : null;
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

    private function libelleStatut(?string $statut): string
    {
        $libelles = [
            'EN_ATTENTE' => 'En attente',
            'CONFIRMEE' => 'Confirmée',
            'EN_PREPARATION' => 'En préparation',
            'PRETE' => 'Prête',
            'EN_LIVRAISON' => 'En livraison',
            'LIVREE' => 'Livrée',
            'ANNULEE' => 'Annulée',
        ];
        $cle = strtoupper(str_replace(' ', '_', (string) $statut));

        return $libelles[$cle] ?? (string) $statut;
    }

    private function libelleModeLivraison(?string $mode): string
    {
        $libelles = [
            'SUR_PLACE' => 'Sur place',
            'A_EMPORTER' => 'À emporter',
            'LIVRAISON' => 'Livraison',
        ];

        return $libelles[(string) $mode] ?? (string) $mode;
    }

    public function pageClientIndex(): void
    {
        $utilisateurId = (int) $this->session->get('utilisateur_id');

        if (!$this->estClient() || $utilisateurId <= 0) {
            $this->app->halt(403, 'Accès réservé aux clients.');
            return;
        }

        $clientId = $this->getClientId($utilisateurId);
        if ($clientId === null) {
            $this->app->halt(403, 'Profil client introuvable.');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT c.id, c.date_commande, c.montant_total,
                    s.libelle AS statut, ml.libelle AS mode_livraison
             FROM commande c
             LEFT JOIN statut s ON s.id = c.id_statut
             LEFT JOIN mode_livraison ml ON ml.id = c.mode_livraison
             WHERE c.id_client = ? AND c.supprime_le IS NULL
             ORDER BY c.date_commande DESC'
        );
        $stmt->execute([$clientId]);
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($commandes as &$commande) {
            $commande['statut_affiche'] = $this->libelleStatut($commande['statut'] ?? null);
            $commande['mode_affiche'] = $this->libelleModeLivraison($commande['mode_livraison'] ?? null);
        }
        unset($commande);

        $this->app->render('client/commandes/index', [
            'baseUrl' => $this->baseUrl(),
            'commandes' => $commandes,
            'csrfToken' => $this->obtenirJetonCsrf(),
        ]);
    }

    public function pageManagerIndex(): void
    {
        if (!$this->estGestionnaire()) {
            $this->app->halt(403, 'Accès réservé aux gestionnaires.');
            return;
        }

        $stmt = $this->db->query(
            'SELECT c.id, c.date_commande, c.montant_total,
                    cl.nom AS nom_client, s.libelle AS statut,
                    ml.libelle AS mode_livraison
             FROM commande c
             INNER JOIN client cl ON cl.id = c.id_client
             LEFT JOIN statut s ON s.id = c.id_statut
             LEFT JOIN mode_livraison ml ON ml.id = c.mode_livraison
             WHERE c.supprime_le IS NULL
             ORDER BY c.date_commande DESC'
        );
        if ($stmt === false) {
            throw new RuntimeException('Impossible de charger les commandes.');
        }

        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($commandes as &$commande) {
            $commande['statut_affiche'] = $this->libelleStatut($commande['statut'] ?? null);
            $commande['mode_affiche'] = $this->libelleModeLivraison($commande['mode_livraison'] ?? null);
        }
        unset($commande);

        $this->app->render('gestionnaire/commandes/index', [
            'baseUrl' => $this->baseUrl(),
            'commandes' => $commandes,
            'csrfToken' => $this->obtenirJetonCsrf(),
        ]);
    }

    public function pageShow(string $id): void
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            $this->app->halt(400, 'Identifiant de commande invalide.');
            return;
        }

        $utilisateurId = (int) $this->session->get('utilisateur_id');
        $estGestionnaire = $this->estGestionnaire();

        if ($utilisateurId <= 0 || (!$estGestionnaire && !$this->estClient())) {
            $this->app->halt(403, 'Accès interdit.');
            return;
        }

        $params = [$id];
        $sql = 'SELECT c.*, cl.nom AS nom_client, s.libelle AS statut,
                       ml.libelle AS mode_livraison
                FROM commande c
                INNER JOIN client cl ON cl.id = c.id_client
                LEFT JOIN statut s ON s.id = c.id_statut
                LEFT JOIN mode_livraison ml ON ml.id = c.mode_livraison
                WHERE c.id = ? AND c.supprime_le IS NULL';

        if (!$estGestionnaire) {
            $clientId = $this->getClientId($utilisateurId);
            if ($clientId === null) {
                $this->app->halt(403, 'Profil client introuvable.');
                return;
            }
            $sql .= ' AND c.id_client = ?';
            $params[] = $clientId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $commande = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$commande) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT cl.id_plat, p.nom, cl.quantite, cl.prix_unitaire,
                    (cl.quantite * cl.prix_unitaire) AS sous_total
             FROM commande_ligne cl
             INNER JOIN plat p ON p.id = cl.id_plat
             WHERE cl.id_commande = ?
             ORDER BY p.nom'
        );
        $stmt->execute([$id]);
        $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            'SELECT h.daty, s.libelle AS statut
             FROM histo_commande h
             INNER JOIN statut s ON s.id = h.id_statut
             WHERE h.id_commande = ?
             ORDER BY h.daty, h.id'
        );
        $stmt->execute([$id]);
        $historique = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($historique as &$evenement) {
            $evenement['statut_affiche'] = $this->libelleStatut($evenement['statut'] ?? null);
        }
        unset($evenement);

        $donnees = [
            'baseUrl' => $this->baseUrl(),
            'commande' => $commande,
            'lignes' => $lignes,
            'historique' => $historique,
            'csrfToken' => $this->obtenirJetonCsrf(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'statutAffiche' => $this->libelleStatut($commande['statut'] ?? null),
            'modeAffiche' => $this->libelleModeLivraison($commande['mode_livraison'] ?? null),
            'statuts' => ['CONFIRMEE', 'EN_PREPARATION', 'PRETE', 'EN_LIVRAISON', 'LIVREE', 'ANNULEE'],
        ];
        $vue = $estGestionnaire ? 'gestionnaire/commandes/show' : 'client/commandes/show';

        $this->app->render($vue, $donnees);
    }

    /**
     * Recherche un libellé dans une table.
     * S'il n'existe pas, il est créé.
     */
    private function getOuCreerId(string $table, string $libelle): int
    {
        $tablesAutorisees = ['statut', 'mode_livraison'];

        if (!in_array($table, $tablesAutorisees, true)) {
            throw new \InvalidArgumentException('Table non autorisée.');
        }

        $stmt = $this->db->prepare(
            "SELECT id FROM {$table} WHERE libelle = ?"
        );

        $stmt->execute([$libelle]);

        $id = $stmt->fetchColumn();

        if ($id !== false) {
            return (int) $id;
        }

        $stmt = $this->db->prepare(
            "INSERT INTO {$table} (libelle) VALUES (?)"
        );

        $stmt->execute([$libelle]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * POST /commandes
     * Transforme le panier en commande.
     */
    public function creer(): void
    {
        $utilisateurId = $this->utilisateurConnecte();

        if ($utilisateurId === null) {
            return;
        }

        if (!$this->estClient()) {
            $this->app->json([
                'success' => false,
                'message' => 'Seuls les clients peuvent créer une commande.'
            ], 403);

            return;
        }

        $clientId = $this->getClientId($utilisateurId);

        if ($clientId === null) {
            $this->app->json([
                'success' => false,
                'message' => 'Aucun profil client associé à cet utilisateur.'
            ], 403);

            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $data = $this->app->request()->data;

        $modeValue = $data->mode_livraison ?? null;
        $adresseValue = $data->adresse_livraison ?? null;
        $modeLivraison = is_string($modeValue) ? trim($modeValue) : '';
        $adresse = is_string($adresseValue) ? trim($adresseValue) : '';

        if (
            !in_array($modeLivraison, ['SUR_PLACE', 'A_EMPORTER', 'LIVRAISON'], true)
            || ($modeLivraison === 'LIVRAISON' && $adresse === '')
            || strlen($adresse) > 255
        ) {
            $this->app->json([
                'success' => false,
                'message' => 'Choisissez un mode valide et renseignez une adresse pour la livraison.'
            ], 400);

            return;
        }

        $this->db->beginTransaction();

        try {
            // Récupérer les plats du panier.
            $stmt = $this->db->prepare(
                'SELECT
                    pl.id_plat,
                    pl.quantite,
                    p.nom,
                    p.prix,
                    p.disponible
                 FROM panier_ligne pl
                 INNER JOIN plat p ON p.id = pl.id_plat
                 WHERE pl.id_client = ?
                   AND p.supprime_le IS NULL'
            );

            $stmt->execute([$clientId]);

            $lignes = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($lignes)) {
                $this->db->rollBack();

                $this->app->json([
                    'success' => false,
                    'message' => 'Votre panier est vide.'
                ], 400);

                return;
            }

            $montantTotal = 0;

            foreach ($lignes as $ligne) {
                if ((int) $ligne['disponible'] !== 1) {
                    throw new \RuntimeException(
                        'Le plat "' . $ligne['nom'] . '" n’est plus disponible.'
                    );
                }

                $montantTotal += (int) $ligne['prix'] * (int) $ligne['quantite'];
            }

            // Récupérer ou créer le statut initial.
            $idStatut = $this->getOuCreerId('statut', 'EN_ATTENTE');

            // Récupérer ou créer le mode de livraison.
            $idMode = $this->getOuCreerId('mode_livraison', $modeLivraison);

            // Créer la commande.
            $stmt = $this->db->prepare(
                'INSERT INTO commande (
                    id_client,
                    cree_par,
                    mode_livraison,
                    adresse_livraison,
                    id_statut,
                    montant_total
                ) VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $clientId,
                $utilisateurId,
                $idMode,
                $adresse !== '' ? $adresse : null,
                $idStatut,
                $montantTotal
            ]);

            $idCommande = (int) $this->db->lastInsertId();

            // Créer les lignes de commande.
            $insertLigne = $this->db->prepare(
                'INSERT INTO commande_ligne (
                    id_commande,
                    id_plat,
                    quantite,
                    prix_unitaire
                ) VALUES (?, ?, ?, ?)'
            );

            foreach ($lignes as $ligne) {
                $insertLigne->execute([
                    $idCommande,
                    $ligne['id_plat'],
                    $ligne['quantite'],
                    $ligne['prix']
                ]);
            }

            // Enregistrer le statut initial dans l'historique.
            $historique = $this->db->prepare(
                'INSERT INTO histo_commande (id_commande, id_statut)
                 VALUES (?, ?)'
            );

            $historique->execute([$idCommande, $idStatut]);

            // Vider le panier après la création réussie.
            $vider = $this->db->prepare(
                'DELETE FROM panier_ligne WHERE id_client = ?'
            );

            $vider->execute([$clientId]);

            $this->db->commit();

            $this->app->json([
                'success' => true,
                'message' => 'Commande créée avec succès.',
                'id_commande' => $idCommande,
                'montant_total' => $montantTotal,
                'statut' => 'En attente'
            ], 201);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->app->json([
                'success' => false,
                'message' => $e instanceof \RuntimeException
                    ? $e->getMessage()
                    : 'Une erreur est survenue lors de la création de la commande.'
            ], $e instanceof \RuntimeException ? 400 : 500);
        }
    }

    /**
     * GET /commandes
     * Un client voit ses commandes.
     * ADMIN et GESTIONNAIRE voient toutes les commandes.
     */
    public function index(): void
    {
        $utilisateurId = $this->utilisateurConnecte();

        if ($utilisateurId === null) {
            return;
        }

        if (!$this->estGestionnaire() && !$this->estClient()) {
            $this->app->json([
                'success' => false,
                'message' => 'Accès interdit.'
            ], 403);

            return;
        }

        if ($this->estGestionnaire()) {
            $stmt = $this->db->query(
                'SELECT
                    c.*,
                    cl.nom AS nom_client,
                    s.libelle AS statut,
                    ml.libelle AS mode_livraison
                 FROM commande c
                 INNER JOIN client cl ON cl.id = c.id_client
                 LEFT JOIN statut s ON s.id = c.id_statut
                 LEFT JOIN mode_livraison ml ON ml.id = c.mode_livraison
                 WHERE c.supprime_le IS NULL
                 ORDER BY c.date_commande DESC'
            );
        } else {
            $clientId = $this->getClientId($utilisateurId);

            if ($clientId === null) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Profil client introuvable.'
                ], 403);

                return;
            }

            $stmt = $this->db->prepare(
                'SELECT
                    c.*,
                    s.libelle AS statut,
                    ml.libelle AS mode_livraison
                 FROM commande c
                 LEFT JOIN statut s ON s.id = c.id_statut
                 LEFT JOIN mode_livraison ml ON ml.id = c.mode_livraison
                 WHERE c.id_client = ?
                   AND c.supprime_le IS NULL
                 ORDER BY c.date_commande DESC'
            );

            $stmt->execute([$clientId]);
        }

        $this->app->json([
            'success' => true,
            'commandes' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    /**
     * GET /commandes/@id
     * Affiche une commande et ses lignes.
     */
    public function show(string $id): void
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Identifiant de commande invalide.'
            ], 400);
            return;
        }

        $utilisateurId = $this->utilisateurConnecte();

        if ($utilisateurId === null) {
            return;
        }

        if (!$this->estGestionnaire() && !$this->estClient()) {
            $this->app->json([
                'success' => false,
                'message' => 'Accès interdit.'
            ], 403);

            return;
        }

        $sql = 'SELECT
                    c.*,
                    cl.nom AS nom_client,
                    s.libelle AS statut,
                    ml.libelle AS mode_livraison
                FROM commande c
                INNER JOIN client cl ON cl.id = c.id_client
                LEFT JOIN statut s ON s.id = c.id_statut
                LEFT JOIN mode_livraison ml ON ml.id = c.mode_livraison
                WHERE c.id = ? AND c.supprime_le IS NULL';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);

        $commande = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$commande) {
            $this->app->json([
                'success' => false,
                'message' => 'Commande introuvable.'
            ], 404);

            return;
        }

        // Un client ne peut consulter que ses propres commandes.
        if (!$this->estGestionnaire()) {
            $clientId = $this->getClientId($utilisateurId);

            if ($clientId === null || (int) $commande['id_client'] !== $clientId) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Accès interdit à cette commande.'
                ], 403);

                return;
            }
        }

        $stmt = $this->db->prepare(
            'SELECT
                cl.id_plat,
                p.nom,
                cl.quantite,
                cl.prix_unitaire,
                (cl.quantite * cl.prix_unitaire) AS sous_total
             FROM commande_ligne cl
             INNER JOIN plat p ON p.id = cl.id_plat
             WHERE cl.id_commande = ?'
        );

        $stmt->execute([$id]);

        $commande['lignes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->json([
            'success' => true,
            'commande' => $commande
        ]);
    }

    /**
     * PUT /commandes/@id/statut
     * Modifie le statut d'une commande.
     */
    public function changerStatut(string $id): void
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Identifiant de commande invalide.'
            ], 400);
            return;
        }

        $utilisateurId = $this->utilisateurConnecte();

        if ($utilisateurId === null) {
            return;
        }

        if (!$this->estGestionnaire()) {
            $this->app->json([
                'success' => false,
                'message' => 'Seuls les administrateurs et gestionnaires peuvent modifier les statuts.'
            ], 403);

            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $data = $this->app->request()->data;
        $libelleValue = $data->libelle ?? null;
        $libelle = is_string($libelleValue) ? trim($libelleValue) : '';

        if (!in_array($libelle, ['CONFIRMEE', 'EN_PREPARATION', 'PRETE', 'EN_LIVRAISON', 'LIVREE', 'ANNULEE'], true)) {
            $this->app->json([
                'success' => false,
                'message' => 'Le statut sélectionné est invalide.'
            ], 400);

            return;
        }

        $check = $this->db->prepare(
            'SELECT id FROM commande
             WHERE id = ? AND supprime_le IS NULL'
        );

        $check->execute([$id]);

        if (!$check->fetch()) {
            $this->app->json([
                'success' => false,
                'message' => 'Commande introuvable.'
            ], 404);

            return;
        }

        $this->db->beginTransaction();

        try {
            $idStatut = $this->getOuCreerId('statut', $libelle);

            $update = $this->db->prepare(
                'UPDATE commande SET id_statut = ? WHERE id = ?'
            );

            $update->execute([$idStatut, $id]);

            $historique = $this->db->prepare(
                'INSERT INTO histo_commande (id_commande, id_statut)
                 VALUES (?, ?)'
            );

            $historique->execute([$id, $idStatut]);

            $this->db->commit();

            $this->app->json([
                'success' => true,
                'message' => 'Statut de la commande mis à jour.',
                'statut' => $libelle
            ]);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->app->json([
                'success' => false,
                'message' => 'Impossible de modifier le statut.'
            ], 500);
        }
    }

    /**
     * GET /commandes/@id/historique
     * Consulte l'historique des statuts.
     */
    public function historique(string $id): void
    {
        $id = filter_var($id, FILTER_VALIDATE_INT);
        if ($id === false || $id <= 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Identifiant de commande invalide.'
            ], 400);
            return;
        }

        $utilisateurId = $this->utilisateurConnecte();

        if ($utilisateurId === null) {
            return;
        }

        if (!$this->estGestionnaire() && !$this->estClient()) {
            $this->app->json([
                'success' => false,
                'message' => 'Accès interdit.'
            ], 403);

            return;
        }

        $check = $this->db->prepare(
            'SELECT id_client FROM commande
             WHERE id = ? AND supprime_le IS NULL'
        );

        $check->execute([$id]);

        $idClientCommande = $check->fetchColumn();

        if (!$idClientCommande) {
            $this->app->json([
                'success' => false,
                'message' => 'Commande introuvable.'
            ], 404);

            return;
        }

        if (!$this->estGestionnaire()) {
            $clientId = $this->getClientId($utilisateurId);

            if ($clientId === null || (int) $idClientCommande !== $clientId) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Accès interdit.'
                ], 403);

                return;
            }
        }

        $stmt = $this->db->prepare(
            'SELECT
                h.id,
                h.daty,
                s.libelle AS statut
             FROM histo_commande h
             INNER JOIN statut s ON s.id = h.id_statut
             WHERE h.id_commande = ?
             ORDER BY h.daty ASC, h.id ASC'
        );

        $stmt->execute([$id]);

        $this->app->json([
            'success' => true,
            'historique' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }
}
