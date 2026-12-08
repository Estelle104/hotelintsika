<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Controller\HomeController;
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

    public function testManagerRendersManagerHome(): void
    {
        $controller = $this->controllerExpectingView('accueil-gestionnaire');
        $controller->manager();
    }

    public function testAdministratorRendersAdministratorHome(): void
    {
        $controller = $this->controllerExpectingView('accueil-administrateur');
        $controller->administrator();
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
            ->addMethods(['render', 'redirect', 'halt'])
            ->getMock();
        $app->method('get')->willReturn('test-nonce');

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
}
