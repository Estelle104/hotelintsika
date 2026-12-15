<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PDOException;

class CaisseController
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
        if (!$this->session->get('utilisateur_id')) {
            $this->app->json([
                'success' => false,
                'message' => 'Veuillez vous connecter.'
            ], 401);
            return false;
        }

        if (!UserRole::isManagerOrAdmin((int) $this->session->get('utilisateur_role'))) {
            $this->app->json([
                'success' => false,
                'message' => 'Accès interdit.'
            ], 403);
            return false;
        }

        return true;
    }

    /**
     * GET /caisses
     * caisse.montant est le solde courant et est mis à jour avec chaque mouvement.
     */
    public function index(): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT id, libelle, montant FROM caisse ORDER BY libelle'
        );
        $stmt->execute();
        $caisses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $soldeTotal = 0;

        foreach ($caisses as $caisse) {
            $montant = (int) $caisse['montant'];

            if ($montant > PHP_INT_MAX - $soldeTotal) {
                $this->app->json([
                    'success' => false,
                    'message' => 'Le solde total dépasse la capacité de calcul.'
                ], 500);
                return;
            }

            $soldeTotal += $montant;
        }

        $this->app->json([
            'success' => true,
            'caisses' => $caisses,
            'solde_total' => $soldeTotal
        ]);
    }

    /**
     * GET /caisses/@id
     */
    public function show(int $id): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT id, libelle, montant FROM caisse WHERE id = ?'
        );
        $stmt->execute([$id]);
        $caisse = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$caisse) {
            $this->app->json([
                'success' => false,
                'message' => 'Caisse introuvable.'
            ], 404);
            return;
        }

        $this->app->json([
            'success' => true,
            'caisse' => $caisse
        ]);
    }

    /**
     * POST /caisses
     * Le solde initial doit être positif selon le schéma SQLite actuel.
     */
    public function store(): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $data = $this->app->request()->data;
        $libelle = trim((string) ($data->libelle ?? ''));
        $montant = filter_var($data->montant ?? null, FILTER_VALIDATE_INT);

        /** @var array<string,string> $erreurs */
        $erreurs = [];

        if ($libelle === '' || strlen($libelle) > 50) {
            $erreurs['libelle'] = 'Le libellé est obligatoire (50 caractères maximum).';
        }

        if ($montant === false || $montant <= 0) {
            $erreurs['montant'] = 'Le solde initial doit être un nombre entier supérieur à 0.';
        }

        if ($erreurs !== []) {
            $this->app->json([
                'success' => false,
                'message' => 'Un libellé et un solde initial positif sont obligatoires.',
                'erreurs' => $erreurs
            ], 400);
            return;
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO caisse (libelle, montant) VALUES (?, ?)'
            );
            $stmt->execute([$libelle, $montant]);

            $this->app->json([
                'success' => true,
                'message' => 'Caisse créée.',
                'id' => (int) $this->db->lastInsertId(),
                'solde' => (int) $montant
            ], 201);
        } catch (PDOException $e) {
            $this->app->json([
                'success' => false,
                'message' => 'Impossible de créer la caisse; ce libellé existe peut-être déjà.'
            ], 409);
        }
    }

    /**
     * GET /caisses/@id/mouvements
     */
    public function mouvements(int $id): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $caisseStmt = $this->db->prepare('SELECT id FROM caisse WHERE id = ?');
        $caisseStmt->execute([$id]);

        if (!$caisseStmt->fetch()) {
            $this->app->json([
                'success' => false,
                'message' => 'Caisse introuvable.'
            ], 404);
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT m.id, m.libelle, m.montant, t.libelle AS type
             FROM mvt_caisse m
             LEFT JOIN type_mvt_argent t ON t.id = m.id_type_mvt_argent
             WHERE m.id_caisse = ?
             ORDER BY m.id DESC'
        );
        $stmt->execute([$id]);

        $this->app->json([
            'success' => true,
            'mouvements' => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);
    }

    /**
     * POST /caisses/@id/mouvements
     */
    public function enregistrerMouvement(int $id): void
    {
        if (!$this->verifierAcces()) {
            return;
        }

        $data = $this->app->request()->data;
        $libelle = trim((string) ($data->libelle ?? ''));
        $type = strtoupper(trim((string) ($data->type ?? '')));
        $montant = filter_var($data->montant ?? null, FILTER_VALIDATE_INT);

        /** @var array<string,string> $erreurs */
        $erreurs = [];

        if ($libelle === '') {
            $erreurs['libelle'] = 'Le libellé est obligatoire.';
        }

        if (!in_array($type, ['ENTREE', 'SORTIE'], true)) {
            $erreurs['type'] = 'Le type doit être ENTREE ou SORTIE.';
        }

        if ($montant === false || $montant <= 0) {
            $erreurs['montant'] = 'Le montant doit être un nombre entier supérieur à 0.';
        }

        if ($erreurs !== []) {
            $this->app->json([
                'success' => false,
                'message' => 'Libellé, type (ENTREE/SORTIE) et montant positif obligatoires.',
                'erreurs' => $erreurs
            ], 400);
            return;
        }

        $this->db->beginTransaction();

        try {
            $caisseStmt = $this->db->prepare(
                'SELECT montant FROM caisse WHERE id = ?'
            );
            $caisseStmt->execute([$id]);
            $caisse = $caisseStmt->fetch(PDO::FETCH_ASSOC);

            if (!$caisse) {
                $this->db->rollBack();
                $this->app->json([
                    'success' => false,
                    'message' => 'Caisse introuvable.'
                ], 404);
                return;
            }

            $soldeActuel = (int) $caisse['montant'];
            $entree = $type === 'ENTREE';

            if (
                ($entree && $montant > PHP_INT_MAX - $soldeActuel)
                || (!$entree && $montant >= $soldeActuel)
            ) {
                $this->db->rollBack();
                $this->app->json([
                    'success' => false,
                    'message' => $entree
                        ? 'Le montant dépasse la capacité de calcul du solde.'
                        : 'Solde insuffisant; la caisse doit conserver un solde positif.'
                ], 409);
                return;
            }

            $nouveauSolde = $entree
                ? $soldeActuel + $montant
                : $soldeActuel - $montant;
            $typeId = $this->getOrCreateMovementTypeId($type);

            $update = $this->db->prepare(
                'UPDATE caisse SET montant = ? WHERE id = ? AND montant = ?'
            );
            $update->execute([$nouveauSolde, $id, $soldeActuel]);

            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                $this->app->json([
                    'success' => false,
                    'message' => 'Le solde a changé; veuillez réessayer.'
                ], 409);
                return;
            }

            $movement = $this->db->prepare(
                'INSERT INTO mvt_caisse (libelle, montant, id_caisse, id_type_mvt_argent)
                 VALUES (?, ?, ?, ?)'
            );
            $movement->execute([$libelle, $montant, $id, $typeId]);

            $this->db->commit();

            $this->app->json([
                'success' => true,
                'message' => 'Mouvement enregistré.',
                'type' => $type,
                'montant' => (int) $montant,
                'solde' => $nouveauSolde
            ], 201);
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $this->app->json([
                'success' => false,
                'message' => 'Impossible d’enregistrer le mouvement de caisse.'
            ], 500);
        }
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

    private function verifierAccesPage(): void
    {
        if (!$this->session->get('utilisateur_id')) {
            $this->app->redirect('/login');
            return;
        }

        if (!UserRole::isManagerOrAdmin((int) $this->session->get('utilisateur_role'))) {
            $this->app->halt(403, 'Accès réservé aux gestionnaires et administrateurs.');
        }
    }

    /** GET /gestionnaire/caisses */
    public function pageIndex(): void
    {
        $this->verifierAccesPage();

        $stmt = $this->db->prepare('SELECT id, libelle, montant FROM caisse ORDER BY libelle');
        $stmt->execute();
        $caisses = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $soldeTotal = 0;
        foreach ($caisses as $caisse) {
            $soldeTotal += (int) $caisse['montant'];
        }

        $this->app->render('gestionnaire/caisses/index', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'caisses' => $caisses,
            'soldeTotal' => $soldeTotal,
        ]);
    }

    /** GET /gestionnaire/caisses/@id/mouvements — mouvements filtrables par type et par date. */
    public function pageMouvements(string $id): void
    {
        $this->verifierAccesPage();

        $idCaisse = filter_var($id, FILTER_VALIDATE_INT);
        if ($idCaisse === false || $idCaisse <= 0) {
            $this->app->halt(404, 'Caisse introuvable.');
            return;
        }

        $stmt = $this->db->prepare('SELECT id, libelle, montant FROM caisse WHERE id = ?');
        $stmt->execute([$idCaisse]);
        $caisse = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($caisse)) {
            $this->app->halt(404, 'Caisse introuvable.');
            return;
        }

        $requete = $this->app->request()->query;
        $typeFiltre = is_string($requete->type ?? null) ? trim($requete->type) : '';
        $dateDu = $this->lireDateFiltre(is_string($requete->du ?? null) ? $requete->du : '');
        $dateAu = $this->lireDateFiltre(is_string($requete->au ?? null) ? $requete->au : '');

        $conditions = ['m.id_caisse = ?'];
        $params = [$idCaisse];

        if ($typeFiltre !== '') {
            $conditions[] = 'COALESCE(t.libelle, \'\') = ?';
            $params[] = $typeFiltre;
        }
        if ($dateDu !== '') {
            $conditions[] = 'm.cree_le >= ?';
            $params[] = $dateDu . ' 00:00:00';
        }
        if ($dateAu !== '') {
            $conditions[] = 'm.cree_le < ?';
            $params[] = gmdate('Y-m-d H:i:s', (int) strtotime($dateAu . ' +1 day'));
        }

        $stmt = $this->db->prepare(
            'SELECT m.id, m.libelle, m.montant, m.cree_le, t.libelle AS type
             FROM mvt_caisse m
             LEFT JOIN type_mvt_argent t ON t.id = m.id_type_mvt_argent
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY m.id DESC'
        );
        $stmt->execute($params);
        $mouvements = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('gestionnaire/caisses/mouvements', [
            'baseUrl' => (string) $this->app->get('flight.base_url'),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'caisse' => $caisse,
            'mouvements' => $mouvements,
            'filtres' => [
                'type' => $typeFiltre,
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
}
