<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;
use Throwable;
use App\Utils\UserRole;
use App\Model\CommandeModel;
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

    private function estAdministrateur(): bool
    {
        return UserRole::isAdmin((int) $this->session->get('utilisateur_role'));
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

    private function verifierJetonCsrfForm(): bool
    {
        $submittedToken = $this->app->request()->data->csrf_token ?? null;
        $token = is_string($submittedToken) ? $submittedToken : '';
        $expected = $this->session->get('commande_csrf_token');

        if (is_string($expected) && $expected !== '' && hash_equals($expected, $token)) {
            return true;
        }

        $this->app->halt(403, 'Jeton CSRF invalide.');
        return false;
    }

    private function commandePossedeUnPaiement(int $idCommande): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM paiement WHERE id_commande = ?');
        $stmt->execute([$idCommande]);

        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Messages de retour des pages apres suppression (statut en requete).
     *
     * @return array<string,string>
     */
    private function messagesSuppression(): array
    {
        return [
            'deleted' => 'Commande supprimée.',
            'deleted_definitif' => 'Commande supprimée définitivement.',
            'missing' => 'Commande introuvable.',
            'used' => 'Cette commande ne peut pas être supprimée car un paiement est enregistré.',
            'forbidden' => 'Suppression définitive réservée à l’administrateur.',
        ];
    }

    private function supprimerDefinitivementLaCommande(int $idCommande): void
    {
        $this->db->beginTransaction();

        try {
            $lignes = $this->db->prepare('DELETE FROM commande_ligne WHERE id_commande = ?');
            $lignes->execute([$idCommande]);

            $historique = $this->db->prepare('DELETE FROM histo_commande WHERE id_commande = ?');
            $historique->execute([$idCommande]);

            $stmt = $this->db->prepare('DELETE FROM commande WHERE id = ?');
            $stmt->execute([$idCommande]);

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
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

    /**
     * Transitions de statut autorisées (contrôlées côté serveur).
     * LIVREE et ANNULEE sont des états terminaux.
     *
     * @return array<int,string>
     */
    private function transitionsAutorisees(?string $statutActuel): array
    {
        $transitions = [
            'EN_ATTENTE' => ['CONFIRMEE', 'ANNULEE'],
            'CONFIRMEE' => ['EN_PREPARATION', 'ANNULEE'],
            'EN_PREPARATION' => ['PRETE', 'ANNULEE'],
            'PRETE' => ['EN_LIVRAISON', 'LIVREE', 'ANNULEE'],
            'EN_LIVRAISON' => ['LIVREE'],
            'LIVREE' => [],
            'ANNULEE' => [],
        ];

        $cle = strtoupper(str_replace(' ', '_', (string) $statutActuel));

        return $transitions[$cle] ?? $transitions['EN_ATTENTE'];
    }

    /** Valide une date de filtre au format AAAA-MM-JJ, sinon retourne ''. */
    private function lireDateFiltre(string $valeur): string
    {
        $valeur = trim($valeur);

        if ($valeur === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return $date !== false && $date->format('Y-m-d') === $valeur ? $valeur : '';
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

        // Filtres : statut (liste blanche), période et recherche client.
        $requete = $this->app->request()->query;
        $statutFiltre = is_string($requete->statut ?? null) ? trim($requete->statut) : '';
        $statutsConnus = ['EN_ATTENTE', 'CONFIRMEE', 'EN_PREPARATION', 'PRETE', 'EN_LIVRAISON', 'LIVREE', 'ANNULEE'];
        if (!in_array($statutFiltre, $statutsConnus, true)) {
            $statutFiltre = '';
        }
        $dateDu = $this->lireDateFiltre(is_string($requete->du ?? null) ? $requete->du : '');
        $dateAu = $this->lireDateFiltre(is_string($requete->au ?? null) ? $requete->au : '');
        $recherche = is_string($requete->q ?? null) ? trim($requete->q) : '';
        $statusSuppression = is_string($requete->status ?? null) ? $requete->status : '';

        $conditions = ['c.supprime_le IS NULL'];
        $params = [];

        if ($statutFiltre !== '') {
            $conditions[] = 'COALESCE(s.libelle, \'\') = ?';
            $params[] = $statutFiltre;
        }
        if ($dateDu !== '') {
            $conditions[] = 'c.date_commande >= ?';
            $params[] = $dateDu . ' 00:00:00';
        }
        if ($dateAu !== '') {
            $conditions[] = 'c.date_commande < ?';
            $params[] = gmdate('Y-m-d H:i:s', (int) strtotime($dateAu . ' +1 day'));
        }
        if ($recherche !== '') {
            $conditions[] = 'cl.nom LIKE ?';
            $params[] = '%' . $recherche . '%';
        }

        $stmt = $this->db->prepare(
            'SELECT c.id, c.date_commande, c.montant_total,
                    cl.nom AS nom_client, s.libelle AS statut,
                    ml.libelle AS mode_livraison
             FROM commande c
             INNER JOIN client cl ON cl.id = c.id_client
             LEFT JOIN statut s ON s.id = c.id_statut
             LEFT JOIN mode_livraison ml ON ml.id = c.mode_livraison
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY c.date_commande DESC'
        );
        $stmt->execute($params);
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
            'filtres' => [
                'statut' => $statutFiltre,
                'du' => $dateDu,
                'au' => $dateAu,
                'q' => $recherche,
                'statuts' => $statutsConnus,
            ],
            'message' => $this->messagesSuppression()[$statusSuppression] ?? '',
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
            'SELECT h.daty, s.libelle AS statut, a.libelle AS ancien_statut,
                    u.nom AS modifie_par
             FROM histo_commande h
             INNER JOIN statut s ON s.id = h.id_statut
             LEFT JOIN statut a ON a.id = h.ancien_statut_id
             LEFT JOIN utilisateur u ON u.id = h.id_utilisateur
             WHERE h.id_commande = ?
             ORDER BY h.daty, h.id'
        );
        $stmt->execute([$id]);
        $historique = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($historique as &$evenement) {
            $evenement['statut_affiche'] = $this->libelleStatut($evenement['statut'] ?? null);
            $evenement['ancien_statut_affiche'] = ($evenement['ancien_statut'] ?? null) !== null
                ? $this->libelleStatut((string) $evenement['ancien_statut'])
                : null;
        }
        unset($evenement);

        try {
            $stmt = $this->db->prepare('SELECT id, libelle FROM caisse ORDER BY libelle');
            $stmt->execute();
            $caisses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable) {
            $caisses = [];
        }

        $donnees = [
            'baseUrl' => $this->baseUrl(),
            'commande' => $commande,
            'lignes' => $lignes,
            'historique' => $historique,
            'csrfToken' => $this->obtenirJetonCsrf(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'statutAffiche' => $this->libelleStatut($commande['statut'] ?? null),
            'modeAffiche' => $this->libelleModeLivraison($commande['mode_livraison'] ?? null),
            'statuts' => $this->transitionsAutorisees(
                is_string($commande['statut'] ?? null) ? $commande['statut'] : null
            ),
            'estAdministrateur' => $this->estAdministrateur(),
            'caisses' => $caisses,
            'message' => $this->messagesSuppression()[
                is_string($this->app->request()->query->status ?? null)
                    ? $this->app->request()->query->status
                    : ''
            ] ?? '',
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

        /** @var array<string,string> $erreurs */
        $erreurs = [];

        if (!in_array($modeLivraison, ['SUR_PLACE', 'A_EMPORTER', 'LIVRAISON'], true)) {
            $erreurs['mode_livraison'] = 'Choisissez un mode de réception valide.';
        }

        if ($modeLivraison === 'LIVRAISON' && $adresse === '') {
            $erreurs['adresse_livraison'] = 'L’adresse de livraison est obligatoire pour une livraison.';
        } elseif (strlen($adresse) > 255) {
            $erreurs['adresse_livraison'] = 'L’adresse de livraison doit contenir au plus 255 caractères.';
        }

        if ($erreurs !== []) {
            $this->app->json([
                'success' => false,
                'message' => 'Choisissez un mode valide et renseignez une adresse pour la livraison.',
                'erreurs' => $erreurs,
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

            $erreursCommande = CommandeModel::valider([
                'client' => $clientId,
                'montant' => $montantTotal,
            ]);

            if ($erreursCommande !== []) {
                $this->db->rollBack();
                $champ = array_key_first($erreursCommande);
                if ($champ === null) {
                    $champ = 'commande';
                }
                $this->app->json([
                    'success' => false,
                    'erreurs' => [
                        $champ => $erreursCommande[$champ],
                    ],
                ], 400);
                return;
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
                'INSERT INTO histo_commande (id_commande, id_statut, ancien_statut_id, id_utilisateur)
                 VALUES (?, ?, NULL, ?)'
            );

            $historique->execute([$idCommande, $idStatut, $utilisateurId]);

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
            $this->repondreErreurs(['libelle' => 'Le statut sélectionné est invalide.']);

            return;
        }

        $check = $this->db->prepare(
            'SELECT c.id_statut, s.libelle AS statut_actuel
             FROM commande c
             LEFT JOIN statut s ON s.id = c.id_statut
             WHERE c.id = ? AND c.supprime_le IS NULL'
        );

        $check->execute([$id]);
        $commandeActuelle = $check->fetch(PDO::FETCH_ASSOC);

        if (!$commandeActuelle) {
            $this->app->json([
                'success' => false,
                'message' => 'Commande introuvable.'
            ], 404);

            return;
        }

        $statutActuel = is_string($commandeActuelle['statut_actuel'] ?? null)
            ? $commandeActuelle['statut_actuel']
            : 'EN_ATTENTE';
        $ancienIdStatut = $commandeActuelle['id_statut'] !== null
            ? (int) $commandeActuelle['id_statut']
            : null;

        if (!in_array($libelle, $this->transitionsAutorisees($statutActuel), true)) {
            $this->app->json([
                'success' => false,
                'message' => 'Transition interdite : ' . $statutActuel . ' → ' . $libelle . '.'
            ], 400);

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
                'INSERT INTO histo_commande (id_commande, id_statut, ancien_statut_id, id_utilisateur)
                 VALUES (?, ?, ?, ?)'
            );

            $historique->execute([$id, $idStatut, $ancienIdStatut, $utilisateurId]);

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
                s.libelle AS statut,
                a.libelle AS ancien_statut,
                u.nom AS modifie_par
             FROM histo_commande h
             INNER JOIN statut s ON s.id = h.id_statut
             LEFT JOIN statut a ON a.id = h.ancien_statut_id
             LEFT JOIN utilisateur u ON u.id = h.id_utilisateur
             WHERE h.id_commande = ?
             ORDER BY h.daty ASC, h.id ASC'
        );

        $stmt->execute([$id]);

        $this->app->json([
            'success' => true,
            'historique' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    /**
     * DELETE /commandes/@id
     * Suppression logique (supprime_le / deleted_at) : par le client
     * proprietaire ou un gestionnaire/administrateur. Bloquee si un
     * paiement est enregistre pour la commande (piece comptable).
     */
    public function supprimer(string $id): void
    {
        $idCommande = filter_var($id, FILTER_VALIDATE_INT);
        if ($idCommande === false || $idCommande <= 0) {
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
            $this->app->json(['success' => false, 'message' => 'Accès interdit.'], 403);
            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $check = $this->db->prepare(
            'SELECT id_client FROM commande WHERE id = ? AND supprime_le IS NULL'
        );
        $check->execute([$idCommande]);
        $idClientCommande = $check->fetchColumn();

        if (!$idClientCommande) {
            $this->app->json(['success' => false, 'message' => 'Commande introuvable.'], 404);
            return;
        }

        if (!$this->estGestionnaire() && $this->getClientId($utilisateurId) !== (int) $idClientCommande) {
            $this->app->json(['success' => false, 'message' => 'Accès interdit à cette commande.'], 403);
            return;
        }

        if ($this->commandePossedeUnPaiement($idCommande)) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer cette commande : un paiement est enregistré.'
            ], 409);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE commande SET supprime_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$idCommande]);

        $this->app->json(['success' => true, 'message' => 'Commande supprimée.']);
    }

    /**
     * DELETE /commandes/@id/definitif
     * Suppression definitive : administrateur uniquement, bloquee si un
     * paiement est enregistre. Les lignes et l'historique sont supprimes
     * avec la commande (transaction).
     */
    public function supprimerDefinitivement(string $id): void
    {
        $idCommande = filter_var($id, FILTER_VALIDATE_INT);
        if ($idCommande === false || $idCommande <= 0) {
            $this->app->json([
                'success' => false,
                'message' => 'Identifiant de commande invalide.'
            ], 400);
            return;
        }

        if ($this->utilisateurConnecte() === null) {
            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        if (!$this->estAdministrateur()) {
            $this->app->json([
                'success' => false,
                'message' => 'Suppression définitive réservée à l’administrateur.'
            ], 403);
            return;
        }

        $check = $this->db->prepare('SELECT id FROM commande WHERE id = ?');
        $check->execute([$idCommande]);

        if (!$check->fetch()) {
            $this->app->json(['success' => false, 'message' => 'Commande introuvable.'], 404);
            return;
        }

        if ($this->commandePossedeUnPaiement($idCommande)) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer définitivement cette commande : un paiement est enregistré.'
            ], 409);
            return;
        }

        try {
            $this->supprimerDefinitivementLaCommande($idCommande);
        } catch (Throwable $e) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de supprimer définitivement cette commande.'
            ], 500);
            return;
        }

        $this->app->json(['success' => true, 'message' => 'Commande supprimée définitivement.']);
    }

    /**
     * POST /gestionnaire/commandes/supprimer/@id (formulaire)
     * Suppression logique par un gestionnaire/administrateur.
     */
    public function pageDelete(string $id): void
    {
        $idCommande = filter_var($id, FILTER_VALIDATE_INT);
        if ($idCommande === false || $idCommande <= 0) {
            $this->app->halt(400, 'Identifiant de commande invalide.');
            return;
        }

        if (!$this->estGestionnaire()) {
            $this->app->halt(403, 'Accès réservé aux gestionnaires.');
            return;
        }

        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        $check = $this->db->prepare(
            'SELECT id FROM commande WHERE id = ? AND supprime_le IS NULL'
        );
        $check->execute([$idCommande]);

        if (!$check->fetch()) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/commandes?status=missing');
            return;
        }

        if ($this->commandePossedeUnPaiement($idCommande)) {
            $this->app->redirect(
                $this->baseUrl() . 'gestionnaire/commandes/' . $idCommande . '?status=used'
            );
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE commande SET supprime_le = CURRENT_TIMESTAMP
             WHERE id = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$idCommande]);

        $this->app->redirect($this->baseUrl() . 'gestionnaire/commandes?status=deleted');
    }

    /**
     * POST /gestionnaire/commandes/supprimer-definitivement/@id (formulaire)
     * Administrateur uniquement (route protegee + verification ici).
     */
    public function pageDeleteDefinitive(string $id): void
    {
        $idCommande = filter_var($id, FILTER_VALIDATE_INT);
        if ($idCommande === false || $idCommande <= 0) {
            $this->app->halt(400, 'Identifiant de commande invalide.');
            return;
        }

        if (!$this->verifierJetonCsrfForm()) {
            return;
        }

        if (!$this->estAdministrateur()) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/commandes?status=forbidden');
            return;
        }

        $check = $this->db->prepare('SELECT id FROM commande WHERE id = ?');
        $check->execute([$idCommande]);

        if (!$check->fetch()) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/commandes?status=missing');
            return;
        }

        if ($this->commandePossedeUnPaiement($idCommande)) {
            $this->app->redirect($this->baseUrl() . 'gestionnaire/commandes?status=used');
            return;
        }

        $this->supprimerDefinitivementLaCommande($idCommande);

        $this->app->redirect($this->baseUrl() . 'gestionnaire/commandes?status=deleted_definitif');
    }
}
