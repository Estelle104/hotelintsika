<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Controller\HomeController;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class HomeControllerTest extends TestCase
{
    public function testIndexRendersVisitorHome(): void
    {
        $controller = $this->controllerExpectingView('accueil-visiteur');
        $controller->index();
    }

    public function testClientRendersClientHome(): void
    {
        $db = $this->createClientDatabase();
        $db->exec("INSERT INTO client (id, id_utilisateur, nom) VALUES (1, 10, 'Client Test')");
        $db->exec("INSERT INTO categorie (id, libelle) VALUES (1, 'Plats')");
        $db->exec(
            "INSERT INTO plat (id, nom, prix, id_categorie, descriptions)
             VALUES (1, 'Romazava', 8000, 1, 'Bouillon')"
        );
        $db->exec("INSERT INTO panier_ligne (id_client, id_plat, quantite) VALUES (1, 1, 2)");
        $db->exec("INSERT INTO statut (id, libelle) VALUES (1, 'EN_PREPARATION')");
        $db->exec(
            "INSERT INTO commande (id, id_client, date_commande, montant_total, id_statut)
             VALUES (15, 1, '2026-12-08 10:00:00', 16000, 1)"
        );

        $app = $this->createApp();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'accueil-client',
                $this->callback(static function (array $data): bool {
                    return $data['nomClient'] === 'Client Test'
                        && count($data['plats']) === 1
                        && $data['plats'][0]['nom'] === 'Romazava'
                        && (int) $data['panierResume']['nombre_articles'] === 1
                        && (int) $data['panierResume']['montant_total'] === 16000
                        && (int) $data['commandeEnCours']['id'] === 15
                        && count($data['commandesRecentes']) === 1;
                })
            );
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', 2);

        (new HomeController($app, $this->createConfig(), $session, $db))->client();
    }

    public function testManagerRendersDashboardWithDatabaseData(): void
    {
        $db = $this->createClientDatabase();
        $db->exec("INSERT INTO client (id, nom) VALUES (1, 'Client Test')");
        $db->exec("INSERT INTO statut (id, libelle) VALUES (1, 'EN_ATTENTE'), (2, 'LIVREE'), (3, 'ANNULEE')");
        $db->exec(
            "INSERT INTO commande (id, id_client, date_commande, montant_total, id_statut)
             VALUES
                (1, 1, datetime('now'), 4000, 1),
                (2, 1, datetime('now'), 5000, 2),
                (3, 1, datetime('now'), 2000, 3)"
        );
        $db->exec(
            "INSERT INTO plat (id, nom, disponible) VALUES
                (1, 'Romazava', 1),
                (2, 'Ravitoto', 0)"
        );

        $app = $this->createApp();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'accueil-gestionnaire',
                $this->callback(static function (array $data): bool {
                    return $data['commandesAujourdhui'] === 3
                        && $data['ventesAujourdhui'] === 9000
                    && $data['chiffreAffairesPeriode'] === 9000
                    && $data['commandesEnAttente'] === 1
                    && $data['periode'] === 'jour'
                    && count($data['evolution']) === 1
                        && $data['nombrePlatsDisponibles'] === 1
                        && count($data['commandes']) === 1
                        && $data['commandes'][0]['statut_affiche'] === 'En attente'
                        && count($data['plats']) === 2
                        && $data['csrfToken'] !== '';
                })
            );
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', UserRole::GESTIONNAIRE);

        (new HomeController($app, $this->createConfig(), $session, $db))->manager();
    }

    public function testManagerDashboardRejectsNonManagerRole(): void
    {
        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/login');
        $app->expects($this->never())->method('render');
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', UserRole::CLIENT);

        (new HomeController($app, $this->createConfig(), $session, $this->createClientDatabase()))->manager();
    }

    public function testAdministratorRendersDatabaseAccountTotalsAndRecentAccounts(): void
    {
        $db = $this->createAdministratorDatabase();
        $app = $this->createApp();
        $app->expects($this->once())
            ->method('render')
            ->with(
                'accueil-administrateur',
                $this->callback(static function (array $data): bool {
                    return $data['nombreComptes'] === 5
                        && $data['comptesActifs'] === 4
                        && $data['nombreVisiteurs'] === 1
                        && $data['nombreClients'] === 2
                        && $data['nombreGestionnaires'] === 1
                        && $data['nombreAdministrateurs'] === 1
                        && $data['nomAdministrateur'] === 'Admin Test'
                        && count($data['comptes']) === 5
                        && $data['comptes'][0]['nom'] === 'Admin Test'
                        && $data['comptes'][0]['role'] === 'Administrateur'
                        && $data['csrfToken'] !== '';
                })
            );
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', UserRole::ADMINISTRATEUR);

        (new HomeController($app, $this->createConfig(), $session, $db))->administrator();
    }

    public function testAdministratorDashboardRejectsNonAdministrator(): void
    {
        $app = $this->createApp();
        $app->expects($this->once())->method('redirect')->with('/login');
        $app->expects($this->never())->method('render');
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', UserRole::CLIENT);

        (new HomeController($app, $this->createConfig(), $session, $this->createClientDatabase()))
            ->administrator();
    }

    public function testAdministratorDashboardRejectsInactiveDatabaseAccount(): void
    {
        $db = $this->createAdministratorDatabase();
        $db->exec('UPDATE utilisateur SET actif = 0 WHERE id = 10');
        $app = $this->createApp();
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Accès interdit : compte administrateur inactif ou introuvable.');
        $app->expects($this->never())->method('render');
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', UserRole::ADMINISTRATEUR);

        (new HomeController($app, $this->createConfig(), $session, $db))->administrator();
    }

    private function controllerExpectingView(string $view): HomeController
    {
        // render() is a mapped Engine method (via __call), not a real method
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['render'])
            ->getMock();

        $app->expects($this->once())
            ->method('render')
            ->with(
            $view,
                $this->callback(static function (array $data): bool {
                    return isset($data['baseUrl'])
                        && $data['baseUrl'] === '/';
                })
            );

        $config = new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);

        return new HomeController(
            $app,
            $config,
            new Session(['start_session' => false]),
            $this->createClientDatabase()
        );
    }

    /** @return Engine&MockObject */
    private function createApp(): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render', 'redirect', 'halt', 'request'])
            ->getMock();
        $app->method('get')->willReturn('test-nonce');
        $request = (object) [
            'query' => (object) ['periode' => 'jour'],
        ];
        $app->method('request')->willReturn($request);

        return $app;
    }

    private function createConfig(): Config
    {
        return new Config([
            'app' => [
                'env' => 'testing',
                'debug' => true,
            ],
        ]);
    }

    private function createClientDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE client (
                id INTEGER PRIMARY KEY,
                id_utilisateur INTEGER,
                nom TEXT,
                supprime_le TEXT
            )'
        );
        $db->exec('CREATE TABLE categorie (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec(
            'CREATE TABLE plat (
                id INTEGER PRIMARY KEY,
                nom TEXT,
                prix INTEGER,
                id_categorie INTEGER,
                descriptions TEXT,
                photo_url TEXT,
                disponible INTEGER NOT NULL DEFAULT 1,
                supprime_le TEXT
            )'
        );
        $db->exec('CREATE TABLE panier_ligne (id_client INTEGER, id_plat INTEGER, quantite INTEGER)');
        $db->exec(
            'CREATE TABLE statut (id INTEGER PRIMARY KEY, libelle TEXT)'
        );
        $db->exec(
            'CREATE TABLE commande (
                id INTEGER PRIMARY KEY,
                id_client INTEGER,
                date_commande TEXT,
                montant_total INTEGER,
                id_statut INTEGER,
                supprime_le TEXT
            )'
        );

        return $db;
    }

    private function createAdministratorDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->exec(
            "INSERT INTO roles (id, libelle) VALUES
                (1, 'Visiteur'), (2, 'Client'), (3, 'Gestionnaire'), (4, 'Administrateur')"
        );
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL,
                id_role INTEGER NOT NULL,
                actif INTEGER NOT NULL,
                cree_le TEXT NOT NULL
            )'
        );
        $db->exec(
            "INSERT INTO utilisateur (id, nom, email, id_role, actif, cree_le) VALUES
                (1, 'Visiteur Test', 'visiteur@example.com', 1, 1, '2026-12-04 10:00:00'),
                (2, 'Client Test', 'client@example.com', 2, 1, '2026-12-05 10:00:00'),
                (3, 'Client Inactif', 'inactif@example.com', 2, 0, '2026-12-06 10:00:00'),
                (4, 'Gestionnaire Test', 'gestionnaire@example.com', 3, 1, '2026-12-07 10:00:00'),
                (10, 'Admin Test', 'admin@example.com', 4, 1, '2026-12-08 10:00:00')"
        );

        return $db;
    }
}
