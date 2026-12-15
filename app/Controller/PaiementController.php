<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PDOException;

class PaiementController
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

    private function clientId(int $utilisateurId): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM client
             WHERE id_utilisateur = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$utilisateurId]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    private function peutVoirTousLesPaiements(): bool
    {
        return UserRole::isManagerOrAdmin(
            (int) $this->session->get('utilisateur_role')
        );
    }

    private function refuserAccesPaiement(): void
    {
        $this->app->json([
            'success' => false,
            'message' => 'Accès interdit.'
        ], 403);
    }

    /** CSRF : en-tête X-CSRF-Token comparé aux jetons des formulaires (client ou gestionnaire). */
    private function verifierJetonCsrf(): bool
    {
        $token = \flight\net\Request::getHeader('X-CSRF-Token');

        foreach (['commande_csrf_token', 'catalogue_csrf_token'] as $cleSession) {
            $expected = $this->session->get($cleSession);

            if (is_string($expected) && $expected !== '' && hash_equals($expected, $token)) {
                return true;
            }
        }

        $this->app->json([
            'success' => false,
            'message' => 'Jeton CSRF invalide.'
        ], 403);

        return false;
    }

    /**
     * GET /paiements
     * Les clients voient leurs paiements; gestionnaires et administrateurs les voient tous.
     */
    public function index(): void
    {
        $utilisateurId = $this->utilisateurConnecte();

        if ($utilisateurId === null) {
            return;
        }

        if (!$this->peutVoirTousLesPaiements() && (int) $this->session->get('utilisateur_role') !== UserRole::CLIENT) {
            $this->refuserAccesPaiement();
            return;
        }

        $sql = 'SELECT p.id, p.id_commande, p.cree_le, p.id_statut, p.montant,
                       p.paye_par, s.libelle AS statut
                FROM paiement p
                INNER JOIN commande c ON c.id = p.id_commande
                LEFT JOIN statut s ON s.id = p.id_statut';
        $params = [];

        if (!$this->peutVoirTousLesPaiements()) {
            $clientId = $this->clientId($utilisateurId);

            if ($clientId === null) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Profil client introuvable.'
                ], 403);
                return;
            }

            $sql .= ' WHERE c.id_client = ?';
            $params[] = $clientId;
        }

        $sql .= ' ORDER BY p.cree_le DESC, p.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $this->app->json([
            'success' => true,
            'paiements' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    /**
     * GET /paiements/@id
     */
    public function show(int $id): void
    {
        $utilisateurId = $this->utilisateurConnecte();

        if ($utilisateurId === null) {
            return;
        }

        $isManager = $this->peutVoirTousLesPaiements();
        $isClient = (int) $this->session->get('utilisateur_role') === UserRole::CLIENT;

        if (!$isManager && !$isClient) {
            $this->refuserAccesPaiement();
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT p.id, p.id_commande, p.cree_le, p.id_statut, p.montant,
                    p.paye_par, s.libelle AS statut, c.id_client
             FROM paiement p
             INNER JOIN commande c ON c.id = p.id_commande
             LEFT JOIN statut s ON s.id = p.id_statut
             WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        $paiement = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$paiement) {
            $this->app->json([
                'success' => false,
                'message' => 'Paiement introuvable.'
            ], 404);
            return;
        }

        if ($isClient) {
            $clientId = $this->clientId($utilisateurId);

            if ($clientId === null || (int) $paiement['id_client'] !== $clientId) {
                $this->refuserAccesPaiement();
                return;
            }
        }

        unset($paiement['id_client']);
        $this->app->json([
            'success' => true,
            'paiement' => $paiement
        ]);
    }

    /**
     * POST /paiements
     * Enregistre le paiement total d'une commande client.
     */
    public function store(): void
    {
        $utilisateurId = $this->utilisateurConnecte();

        if ($utilisateurId === null) {
            return;
        }

        $estClient = (int) $this->session->get('utilisateur_role') === UserRole::CLIENT;

        // Un client paie ses commandes ; un gestionnaire/administrateur peut
        // enregistrer le paiement pour le compte d'un client (cahier 4.11).
        if (!$estClient && !$this->peutVoirTousLesPaiements()) {
            $this->refuserAccesPaiement();
            return;
        }

        if (!$this->verifierJetonCsrf()) {
            return;
        }

        $data = $this->app->request()->data;
        $idCommande = filter_var($data->id_commande ?? null, FILTER_VALIDATE_INT);
        $montant = filter_var($data->montant ?? null, FILTER_VALIDATE_INT);
        $idCaisse = null;
        $idCaisseInput = $data->id_caisse ?? null;

        if ($idCaisseInput !== null && $idCaisseInput !== '') {
            $idCaisse = filter_var($idCaisseInput, FILTER_VALIDATE_INT);
        }

        /** @var array<string,string> $erreurs */
        $erreurs = [];

        if ($idCommande === false || $idCommande <= 0) {
            $erreurs['id_commande'] = 'La commande est invalide.';
        }

        if ($montant === false || $montant <= 0) {
            $erreurs['montant'] = 'Le montant doit être un nombre entier supérieur à 0.';
        }

        if ($idCaisse !== null && ($idCaisse === false || $idCaisse <= 0)) {
            $erreurs['id_caisse'] = 'La caisse sélectionnée est invalide.';
        }

        if ($erreurs !== []) {
            $this->app->json([
                'success' => false,
                'message' => 'Commande, montant ou caisse invalide.',
                'erreurs' => $erreurs
            ], 400);
            return;
        }

        $clientId = $estClient ? $this->clientId($utilisateurId) : null;

        if ($estClient && $clientId === null) {
            $this->app->json([
                'success' => false,
                'message' => 'Profil client introuvable.'
            ], 403);
            return;
        }

        $stmt = $this->db->prepare(
            "SELECT id FROM statut WHERE libelle = 'CONFIRMEE' ORDER BY id LIMIT 1"
        );
        $stmt->execute();
        $idStatut = $stmt->fetchColumn();

        if ($idStatut === false) {
            $this->app->json([
                'success' => false,
                'message' => 'Le statut CONFIRMEE est absent. Appliquez les migrations.'
            ], 500);
            return;
        }

        $payePar = trim((string) $this->session->get('utilisateur_nom', ''));
        if ($payePar === '') {
            $payePar = 'Utilisateur #' . $utilisateurId;
        }

        $this->db->beginTransaction();

        try {
            if ($clientId !== null) {
                $commandeStmt = $this->db->prepare(
                    'SELECT id, montant_total FROM commande
                     WHERE id = ? AND id_client = ? AND supprime_le IS NULL'
                );
                $commandeStmt->execute([$idCommande, $clientId]);
            } else {
                $commandeStmt = $this->db->prepare(
                    'SELECT id, montant_total FROM commande
                     WHERE id = ? AND supprime_le IS NULL'
                );
                $commandeStmt->execute([$idCommande]);
            }
            $commande = $commandeStmt->fetch(PDO::FETCH_ASSOC);

            if (!$commande) {
                $this->db->rollBack();
                $this->app->json([
                    'success' => false,
                    'message' => 'Commande introuvable.'
                ], 404);
                return;
            }

            if ((int) $montant !== (int) $commande['montant_total']) {
                $this->db->rollBack();
                $this->app->json([
                    'success' => false,
                    'message' => 'Le paiement doit correspondre au montant total de la commande.',
                    'erreurs' => ['montant' => 'Le paiement doit correspondre au montant total de la commande.']
                ], 400);
                return;
            }

            $existingStmt = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM paiement p
                 LEFT JOIN statut s ON s.id = p.id_statut
                 WHERE p.id_commande = ? AND COALESCE(s.libelle, '') <> 'ANNULEE'"
            );
            $existingStmt->execute([$idCommande]);

            if ((int) $existingStmt->fetchColumn() > 0) {
                $this->db->rollBack();
                $this->app->json([
                    'success' => false,
                    'message' => 'Cette commande possède déjà un paiement actif.'
                ], 409);
                return;
            }

            if ($idCaisse !== null) {
                $caisseStmt = $this->db->prepare('SELECT montant FROM caisse WHERE id = ?');
                $caisseStmt->execute([$idCaisse]);
                $caisse = $caisseStmt->fetch(PDO::FETCH_ASSOC);

                if (!$caisse) {
                    $this->db->rollBack();
                    $this->app->json([
                        'success' => false,
                        'message' => 'Caisse introuvable.'
                    ], 404);
                    return;
                }

                if ($montant > PHP_INT_MAX - (int) $caisse['montant']) {
                    $this->db->rollBack();
                    $this->app->json([
                        'success' => false,
                        'message' => 'Le paiement dépasse la capacité de calcul du solde de caisse.'
                    ], 409);
                    return;
                }
            }

            $insert = $this->db->prepare(
                'INSERT INTO paiement (id_commande, id_statut, montant, paye_par)
                 VALUES (?, ?, ?, ?)'
            );
            $insert->execute([$idCommande, (int) $idStatut, $montant, $payePar]);
            $idPaiement = (int) $this->db->lastInsertId();

            if ($idCaisse !== null) {
                $typeId = $this->getOrCreateMovementTypeId('ENTREE');
                $movementLabel = 'Paiement #' . $idPaiement . ' / commande #' . $idCommande;

                $movement = $this->db->prepare(
                    'INSERT INTO mvt_caisse (libelle, montant, id_caisse, id_type_mvt_argent)
                     VALUES (?, ?, ?, ?)'
                );
                $movement->execute([$movementLabel, $montant, $idCaisse, $typeId]);

                $balanceUpdate = $this->db->prepare(
                    'UPDATE caisse SET montant = montant + ? WHERE id = ?'
                );
                $balanceUpdate->execute([$montant, $idCaisse]);
            }

            $this->db->commit();

            $this->app->json([
                'success' => true,
                'message' => 'Paiement enregistré.',
                'id' => $idPaiement,
                'id_commande' => (int) $idCommande,
                'montant' => (int) $montant,
                'statut' => 'CONFIRMEE',
                'mouvement_caisse' => $idCaisse !== null
            ], 201);
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->app->json([
                'success' => false,
                'message' => 'Impossible d’enregistrer le paiement.'
            ], 500);
        }
    }

    private function getOrCreateMovementTypeId(string $libelle): int
    {
        $stmt = $this->db->prepare(
            'SELECT id FROM type_mvt_argent WHERE libelle = ? ORDER BY id LIMIT 1'
        );
        $stmt->execute([$libelle]);
        $id = $stmt->fetchColumn();

        if ($id !== false) {
            return (int) $id;
        }

        $insert = $this->db->prepare(
            'INSERT INTO type_mvt_argent (libelle) VALUES (?)'
        );
        $insert->execute([$libelle]);

        return (int) $this->db->lastInsertId();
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

    /** GET /gestionnaire/paiements — liste filtrable + enregistrement d'un paiement. */
    public function pageIndex(): void
    {
        if (!$this->peutVoirTousLesPaiements()) {
            $this->app->halt(403, 'Accès réservé aux gestionnaires et administrateurs.');
            return;
        }

        $requete = $this->app->request()->query;
        $statutFiltre = is_string($requete->statut ?? null) ? trim($requete->statut) : '';
        $dateDu = $this->lireDateFiltre(is_string($requete->du ?? null) ? $requete->du : '');
        $dateAu = $this->lireDateFiltre(is_string($requete->au ?? null) ? $requete->au : '');

        $conditions = ['c.supprime_le IS NULL'];
        $params = [];

        if ($statutFiltre !== '') {
            $conditions[] = "COALESCE(s.libelle, '') = ?";
            $params[] = $statutFiltre;
        }
        if ($dateDu !== '') {
            $conditions[] = 'p.cree_le >= ?';
            $params[] = $dateDu . ' 00:00:00';
        }
        if ($dateAu !== '') {
            $conditions[] = 'p.cree_le < ?';
            $params[] = gmdate('Y-m-d H:i:s', (int) strtotime($dateAu . ' +1 day'));
        }

        $stmt = $this->db->prepare(
            'SELECT p.id, p.id_commande, p.cree_le, p.montant, p.paye_par,
                    s.libelle AS statut, cl.nom AS nom_client
             FROM paiement p
             INNER JOIN commande c ON c.id = p.id_commande
             LEFT JOIN client cl ON cl.id = c.id_client
             LEFT JOIN statut s ON s.id = p.id_statut
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY p.cree_le DESC, p.id DESC'
        );
        $stmt->execute($params);
        $paiements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            "SELECT c.id, c.montant_total, cl.nom AS nom_client, c.date_commande
             FROM commande c
             INNER JOIN client cl ON cl.id = c.id_client
             WHERE c.supprime_le IS NULL
               AND NOT EXISTS (
                   SELECT 1 FROM paiement p
                   LEFT JOIN statut s2 ON s2.id = p.id_statut
                   WHERE p.id_commande = c.id AND COALESCE(s2.libelle, '') <> 'ANNULEE'
               )
             ORDER BY c.date_commande ASC"
        );
        $stmt->execute();
        $commandesImpayees = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare('SELECT id, libelle FROM caisse ORDER BY libelle');
        $stmt->execute();
        $caisses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('gestionnaire/paiements/index', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'paiements' => $paiements,
            'commandesImpayees' => $commandesImpayees,
            'caisses' => $caisses,
            'filtres' => [
                'statut' => $statutFiltre,
                'du' => $dateDu,
                'au' => $dateAu,
            ],
        ]);
    }

    private function lireDateFiltre(string $valeur): string
    {
        $valeur = trim($valeur);

        if ($valeur === '') {
            return '';
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        return $date !== false && $date->format('Y-m-d') === $valeur ? $valeur : '';
    }
}
