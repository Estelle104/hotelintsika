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
        $this->renderHome('accueil-visiteur');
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
        $this->renderHome('accueil-gestionnaire');
    }

    public function administrator(): void
    {
        $this->renderHome('accueil-administrateur');
    }

    private function renderHome(string $view): void
    {
        $this->app->render($view, [
            'baseUrl' => $this->config->baseUrl(),
            'csrfToken' => $this->obtenirJetonCsrf(),
        ]);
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

        return $libelles[(string) $statut] ?? (string) $statut;
    }
}
