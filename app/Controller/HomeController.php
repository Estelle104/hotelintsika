<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\UserRole;
use flight\Engine;
use flight\database\SimplePdo;
use flight\Session;
use PDO;

/**
 * Welcome page controller — canonical controller example for the skeleton.
 *
 * No Flight:: facade. No $_ENV. Inject what you need.
 */
class HomeController
{
    /** @var Engine */
    private $app;

    /** @var Config */
    private $config;
    private Session $session;
    private SimplePdo $db;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, Config $config, Session $session, SimplePdo $db)
    {
        $this->app = $app;
        $this->config = $config;
        $this->session = $session;
        $this->db = $db;
    }

    public function index(): void
    {
        // Page publique du visiteur : plats et catégories réels, depuis la base.
        $stmt = $this->db->query(
            'SELECT p.id, p.nom, p.prix, p.descriptions, p.photo_url, p.disponible,
                    c.libelle AS categorie
             FROM plat p
             INNER JOIN categorie c ON c.id = p.id_categorie
             WHERE p.supprime_le IS NULL
             ORDER BY c.libelle, p.nom'
        );
        $plats = $stmt === false ? [] : $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->query('SELECT id, libelle FROM categorie ORDER BY libelle');
        $categories = $stmt === false ? [] : $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('accueil-visiteur', [
            'baseUrl' => $this->config->baseUrl(),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'plats' => $plats,
            'categories' => $categories,
        ]);
    }

    public function client(): void
    {
        $utilisateurId = (int) $this->session->get('utilisateur_id');

        if (
            $utilisateurId <= 0
            || (int) $this->session->get('utilisateur_role') !== UserRole::CLIENT
        ) {
            $this->app->redirect('/login');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT id, nom
             FROM client
             WHERE id_utilisateur = ? AND supprime_le IS NULL'
        );
        $stmt->execute([$utilisateurId]);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$client) {
            $this->app->halt(403, 'Profil client introuvable.');
            return;
        }

        $clientId = (int) $client['id'];
        $stmt = $this->db->query(
            'SELECT p.id, p.nom, p.prix, p.descriptions, p.photo_url,
                    c.libelle AS categorie
             FROM plat p
             INNER JOIN categorie c ON c.id = p.id_categorie
             WHERE p.disponible = 1 AND p.supprime_le IS NULL
             ORDER BY c.libelle, p.nom
             LIMIT 4'
        );
        if ($stmt === false) {
            throw new \RuntimeException('Impossible de charger le menu client.');
        }
        $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmt = $this->db->prepare(
            'SELECT COUNT(pl.id_plat) AS nombre_articles,
                    COALESCE(SUM(p.prix * pl.quantite), 0) AS montant_total
             FROM client cl
             LEFT JOIN panier_ligne pl ON pl.id_client = cl.id
             LEFT JOIN plat p ON p.id = pl.id_plat AND p.supprime_le IS NULL
             WHERE cl.id = ?'
        );
        $stmt->execute([$clientId]);
        $panierResume = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($panierResume)) {
            throw new \RuntimeException('Impossible de charger le résumé du panier.');
        }

        $stmt = $this->db->prepare(
            'SELECT c.id, c.date_commande, c.montant_total, s.libelle AS statut
             FROM commande c
             LEFT JOIN statut s ON s.id = c.id_statut
             WHERE c.id_client = ?
               AND c.supprime_le IS NULL
               AND COALESCE(s.libelle, \'\') NOT IN (\'LIVREE\', \'ANNULEE\')
             ORDER BY c.date_commande DESC
             LIMIT 1'
        );
        $stmt->execute([$clientId]);
        $commandeEnCours = $stmt->fetch(PDO::FETCH_ASSOC);
        if (is_array($commandeEnCours)) {
            $commandeEnCours['statut_affiche'] = $this->libelleStatut($commandeEnCours['statut'] ?? null);
        } else {
            $commandeEnCours = null;
        }

        $stmt = $this->db->prepare(
            'SELECT c.id, c.date_commande, c.montant_total, s.libelle AS statut
             FROM commande c
             LEFT JOIN statut s ON s.id = c.id_statut
             WHERE c.id_client = ? AND c.supprime_le IS NULL
             ORDER BY c.date_commande DESC
             LIMIT 5'
        );
        $stmt->execute([$clientId]);
        $commandesRecentes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($commandesRecentes as &$commande) {
            $commande['statut_affiche'] = $this->libelleStatut($commande['statut'] ?? null);
        }
        unset($commande);

        $this->app->render('accueil-client', [
            'baseUrl' => $this->config->baseUrl(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'nomClient' => (string) $client['nom'],
            'plats' => $plats,
            'panierResume' => $panierResume,
            'commandeEnCours' => $commandeEnCours,
            'commandesRecentes' => $commandesRecentes,
        ]);
    }

    public function manager(): void
    {
        $utilisateurId = (int) $this->session->get('utilisateur_id');
        $roleId = (int) $this->session->get('utilisateur_role');

        if ($utilisateurId <= 0 || !UserRole::isManagerOrAdmin($roleId)) {
            $this->app->redirect('/login');
            return;
        }

        $period = (string) ($this->app->request()->query->periode ?? 'jour');
        if (!in_array($period, ['jour', '7jours', 'mois'], true)) {
            $period = 'jour';
        }

        $aujourdhui = new \DateTimeImmutable('today');
        if ($period === 'jour') {
            $debutPeriode = $aujourdhui;
            $finPeriode = $aujourdhui->modify('+1 day');
            $nombreJours = 1;
        } elseif ($period === '7jours') {
            $debutPeriode = $aujourdhui->modify('-6 days');
            $finPeriode = $aujourdhui->modify('+1 day');
            $nombreJours = 7;
        } else {
            $debutPeriode = $aujourdhui->modify('first day of this month');
            $finPeriode = $debutPeriode->modify('+1 month');
            $nombreJours = (int) $debutPeriode->format('t');
        }

        $debutSql = $debutPeriode->format('Y-m-d 00:00:00');
        $finSql = $finPeriode->format('Y-m-d 00:00:00');
        $debutJournee = $aujourdhui->format('Y-m-d 00:00:00');
        $finJournee = $aujourdhui->modify('+1 day')->format('Y-m-d 00:00:00');

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS commandes_aujourdhui,
                    COALESCE(SUM(CASE WHEN COALESCE(s.libelle, '') = 'ANNULEE'
                                      THEN 0 ELSE c.montant_total END), 0) AS ventes_aujourdhui,
                    (SELECT COUNT(*)
                     FROM commande cp
                     LEFT JOIN statut sp ON sp.id = cp.id_statut
                     WHERE cp.supprime_le IS NULL
                       AND COALESCE(sp.libelle, '') NOT IN ('LIVREE', 'ANNULEE')) AS commandes_en_attente,
                    (SELECT COALESCE(SUM(
                        CASE WHEN COALESCE(s2.libelle, '') = 'ANNULEE'
                             THEN 0 ELSE cp2.montant_total END), 0)
                     FROM commande cp2
                     LEFT JOIN statut s2 ON s2.id = cp2.id_statut
                     WHERE cp2.supprime_le IS NULL
                       AND cp2.date_commande >= ? AND cp2.date_commande < ?) AS chiffre_affaires_periode
             FROM commande c
             LEFT JOIN statut s ON s.id = c.id_statut
             WHERE c.supprime_le IS NULL
               AND c.date_commande >= ?
               AND c.date_commande < ?"
        );
        $stmt->execute([$debutSql, $finSql, $debutJournee, $finJournee]);
        $resume = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($resume)) {
            throw new \RuntimeException('Impossible de lire les statistiques du tableau de bord.');
        }

        $stmt = $this->db->prepare(
            "SELECT substr(c.date_commande, 1, 10) AS jour,
                    COUNT(*) AS nombre_commandes,
                    COALESCE(SUM(CASE WHEN COALESCE(s.libelle, '') = 'ANNULEE'
                                      THEN 0 ELSE c.montant_total END), 0) AS chiffre_affaires
             FROM commande c
             LEFT JOIN statut s ON s.id = c.id_statut
             WHERE c.supprime_le IS NULL
               AND c.date_commande >= ? AND c.date_commande < ?
             GROUP BY substr(c.date_commande, 1, 10)
             ORDER BY jour"
        );
        $stmt->execute([$debutSql, $finSql]);
        $evolutionParJour = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $ligne) {
            $evolutionParJour[(string) $ligne['jour']] = [
                'nombre_commandes' => (int) $ligne['nombre_commandes'],
                'chiffre_affaires' => (int) $ligne['chiffre_affaires'],
            ];
        }

        $evolution = [];
        for ($index = 0; $index < $nombreJours; $index++) {
            $date = $debutPeriode->modify("+{$index} day");
            $jour = $date->format('Y-m-d');
            $evolution[] = [
                'label' => $period === 'jour'
                    ? $date->format('d/m')
                    : $date->format('d/m'),
                'nombre_commandes' => $evolutionParJour[$jour]['nombre_commandes'] ?? 0,
                'chiffre_affaires' => $evolutionParJour[$jour]['chiffre_affaires'] ?? 0,
            ];
        }

        $stmt = $this->db->query(
            "SELECT c.id, c.date_commande, c.montant_total,
                    cl.nom AS nom_client, s.libelle AS statut
             FROM commande c
             INNER JOIN client cl ON cl.id = c.id_client
             LEFT JOIN statut s ON s.id = c.id_statut
             WHERE c.supprime_le IS NULL
               AND COALESCE(s.libelle, '') NOT IN ('LIVREE', 'ANNULEE')
             ORDER BY c.date_commande ASC
             LIMIT 8"
        );
        if ($stmt === false) {
            throw new \RuntimeException('Impossible de charger les commandes à traiter.');
        }
        $commandes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($commandes as &$commande) {
            $commande['statut_affiche'] = $this->libelleStatut($commande['statut'] ?? null);
        }
        unset($commande);

        $stmt = $this->db->query(
            'SELECT id, nom, disponible
             FROM plat
             WHERE supprime_le IS NULL
             ORDER BY nom'
        );
        if ($stmt === false) {
            throw new \RuntimeException('Impossible de charger la disponibilité des plats.');
        }
        $plats = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $platsDisponibles = 0;
        foreach ($plats as $plat) {
            if ((int) $plat['disponible'] === 1) {
                $platsDisponibles++;
            }
        }

        $stockBas = [];
        try {
            $stockStmt = $this->db->query(
                'SELECT id, nom, stock FROM plat
                 WHERE supprime_le IS NULL AND stock IS NOT NULL AND stock <= 5
                 ORDER BY stock, nom'
            );
            $stockBas = $stockStmt === false ? [] : $stockStmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable) {
            $stockBas = [];
        }

        $retardStmt = $this->db->query(
            "SELECT c.id, c.date_commande FROM commande c
             LEFT JOIN statut s ON s.id = c.id_statut
             WHERE c.supprime_le IS NULL
               AND COALESCE(s.libelle, '') NOT IN ('LIVREE', 'ANNULEE')
               AND c.date_commande < datetime('now', '-1 day')
             ORDER BY c.date_commande"
        );
        $commandesEnRetard = $retardStmt === false ? [] : $retardStmt->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('accueil-gestionnaire', [
            'baseUrl' => $this->config->baseUrl(),
            'cspNonce' => (string) $this->app->get('csp_nonce'),
            'csrfToken' => $this->obtenirJetonCsrf('catalogue_csrf_token'),
            'nomGestionnaire' => (string) $this->session->get('utilisateur_nom'),
            'commandesAujourdhui' => (int) $resume['commandes_aujourdhui'],
            'ventesAujourdhui' => (int) $resume['ventes_aujourdhui'],
            'chiffreAffairesPeriode' => (int) $resume['chiffre_affaires_periode'],
            'commandesEnAttente' => (int) $resume['commandes_en_attente'],
            'periode' => $period,
            'evolution' => $evolution,
            'nombrePlatsDisponibles' => $platsDisponibles,
            'commandes' => $commandes,
            'plats' => $plats,
            'stockBas' => $stockBas,
            'commandesEnRetard' => $commandesEnRetard,
        ]);
    }

    public function administrator(): void
    {
        $utilisateurId = (int) $this->session->get('utilisateur_id');
        if (
            $utilisateurId <= 0
            || (int) $this->session->get('utilisateur_role') !== UserRole::ADMINISTRATEUR
        ) {
            $this->app->redirect('/login');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT nom
             FROM utilisateur
             WHERE id = ? AND id_role = ? AND actif = 1'
        );
        $stmt->execute([$utilisateurId, UserRole::ADMINISTRATEUR]);
        $nomAdministrateur = $stmt->fetchColumn();
        if (!is_string($nomAdministrateur)) {
            $this->app->halt(403, 'Accès interdit : compte administrateur inactif ou introuvable.');
            return;
        }

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS nombre_comptes,
                    COALESCE(SUM(CASE WHEN actif = 1 THEN 1 ELSE 0 END), 0) AS comptes_actifs,
                    COALESCE(SUM(CASE WHEN id_role = ? THEN 1 ELSE 0 END), 0) AS nombre_visiteurs,
                    COALESCE(SUM(CASE WHEN id_role = ? THEN 1 ELSE 0 END), 0) AS nombre_clients,
                    COALESCE(SUM(CASE WHEN id_role = ? THEN 1 ELSE 0 END), 0) AS nombre_gestionnaires,
                    COALESCE(SUM(CASE WHEN id_role = ? THEN 1 ELSE 0 END), 0) AS nombre_administrateurs
             FROM utilisateur'
        );
        $stmt->execute([
            UserRole::VISITEUR,
            UserRole::CLIENT,
            UserRole::GESTIONNAIRE,
            UserRole::ADMINISTRATEUR,
        ]);
        $statistiques = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($statistiques)) {
            throw new \RuntimeException('Impossible de charger les statistiques des comptes.');
        }

        $stmt = $this->db->query(
            'SELECT u.id, u.nom, u.email, u.actif, u.cree_le, r.libelle AS role
             FROM utilisateur u
             INNER JOIN roles r ON r.id = u.id_role
             ORDER BY u.cree_le DESC, u.id DESC
             LIMIT 10'
        );
        if ($stmt === false) {
            throw new \RuntimeException('Impossible de charger les comptes récents.');
        }

        $this->app->render('accueil-administrateur', [
            'baseUrl' => $this->config->baseUrl(),
            'csrfToken' => $this->obtenirJetonCsrf(),
            'nomAdministrateur' => $nomAdministrateur,
            'nombreComptes' => (int) $statistiques['nombre_comptes'],
            'comptesActifs' => (int) $statistiques['comptes_actifs'],
            'nombreVisiteurs' => (int) $statistiques['nombre_visiteurs'],
            'nombreClients' => (int) $statistiques['nombre_clients'],
            'nombreGestionnaires' => (int) $statistiques['nombre_gestionnaires'],
            'nombreAdministrateurs' => (int) $statistiques['nombre_administrateurs'],
            'comptes' => $stmt->fetchAll(PDO::FETCH_ASSOC),
        ]);
    }

    private function renderHome(string $view): void
    {
        $this->app->render($view, [
            'baseUrl' => $this->config->baseUrl(),
            'csrfToken' => $this->obtenirJetonCsrf(),
        ]);
    }

    private function obtenirJetonCsrf(string $key = 'commande_csrf_token'): string
    {
        $token = $this->session->get($key);

        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set($key, $token);
        }

        return $token;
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

        // return $libelles[(string) $statut] ?? (string) $statut;
        return $libelles[$statut ?? ''] ?? (string) $statut;
    }
}
