<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CommandeController;
use App\Model\CommandeModel;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CommandeControllerTest extends TestCase
{
    public function testSharedOrderValidationRejectsNegativeAndZeroAmounts(): void
    {
        self::assertSame(
            ['montant' => 'entier positif attendu'],
            CommandeModel::valider(['client' => 1, 'montant' => -5])
        );
        self::assertSame(
            ['montant' => 'entier positif attendu'],
            CommandeModel::valider(['client' => 1, 'montant' => 0])
        );
        self::assertSame([], CommandeModel::valider(['client' => 1, 'montant' => '2500']));
    }

    /**
     * @dataProvider gestionnaireRoles
     */
    public function testManagerAndAdministratorCanListAllOrders(int $roleId): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->expects($this->once())
            ->method('json')
            ->with($this->callback(static function (array $payload): bool {
                return $payload['success'] === true && $payload['commandes'] === [];
            }));

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 1);
        $session->set('utilisateur_role', $roleId);

        $controller = new CommandeController($app, $this->createDatabase(), $session);
        $controller->index();
    }

    public function testVisitorCannotListOrdersAsAClient(): void
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['json'])
            ->getMock();
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === false;
                }),
                403
            );

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 1);
        $session->set('utilisateur_role', 1);

        $controller = new CommandeController($app, $this->createDatabase(), $session);
        $controller->index();
    }

    public function testClientAndManagerOrderPagesRenderTheirOrders(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO client (id, id_utilisateur, nom) VALUES (1, 10, 'Rakoto')");
        $db->exec("INSERT INTO statut (id, libelle) VALUES (1, 'EN_ATTENTE')");
        $db->exec("INSERT INTO mode_livraison (id, libelle) VALUES (1, 'SUR_PLACE')");
        $db->exec(
            "INSERT INTO commande
                (id, id_client, id_statut, mode_livraison, date_commande, montant_total)
             VALUES (1, 1, 1, 1, '2026-12-08 10:00:00', 8000)"
        );

        $clientApp = $this->createPageApp();
        $clientApp->expects($this->once())
            ->method('render')
            ->with(
                'client/commandes/index',
                $this->callback(static function (array $data): bool {
                    return count($data['commandes']) === 1
                        && $data['commandes'][0]['statut_affiche'] === 'En attente'
                        && $data['commandes'][0]['mode_affiche'] === 'Sur place';
                })
            );
        $clientSession = new Session(['start_session' => false]);
        $clientSession->set('utilisateur_id', 10);
        $clientSession->set('utilisateur_role', 2);
        (new CommandeController($clientApp, $db, $clientSession))->pageClientIndex();

        $managerApp = $this->createPageApp();
        $managerApp->expects($this->once())
            ->method('render')
            ->with(
                'gestionnaire/commandes/index',
                $this->callback(static function (array $data): bool {
                    return count($data['commandes']) === 1
                        && $data['commandes'][0]['nom_client'] === 'Rakoto'
                        && $data['commandes'][0]['statut_affiche'] === 'En attente';
                })
            );
        $managerSession = new Session(['start_session' => false]);
        $managerSession->set('utilisateur_id', 11);
        $managerSession->set('utilisateur_role', 3);
        (new CommandeController($managerApp, $db, $managerSession))->pageManagerIndex();
    }

    public function testClientCanCreateOrderFromCart(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE client (id INTEGER PRIMARY KEY, id_utilisateur INTEGER, supprime_le TEXT)');
        $db->exec('CREATE TABLE statut (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT)');
        $db->exec('CREATE TABLE mode_livraison (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT)');
        $db->exec(
            'CREATE TABLE plat (
                id INTEGER PRIMARY KEY,
                nom TEXT,
                prix INTEGER,
                disponible INTEGER,
                supprime_le TEXT
            )'
        );
        $db->exec('CREATE TABLE panier (id_client INTEGER PRIMARY KEY)');
        $db->exec(
            'CREATE TABLE panier_ligne (
                id_client INTEGER,
                id_plat INTEGER,
                quantite INTEGER
            )'
        );
        $db->exec(
            'CREATE TABLE commande (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_client INTEGER,
                cree_par INTEGER,
                mode_livraison INTEGER,
                adresse_livraison TEXT,
                id_statut INTEGER,
                montant_total INTEGER,
                date_commande TEXT DEFAULT CURRENT_TIMESTAMP,
                supprime_le TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE commande_ligne (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_commande INTEGER,
                id_plat INTEGER,
                quantite INTEGER,
                prix_unitaire INTEGER
            )'
        );
        $db->exec(
            'CREATE TABLE histo_commande (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_commande INTEGER,
                id_statut INTEGER,
                ancien_statut_id INTEGER,
                id_utilisateur INTEGER,
                daty TEXT DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $db->exec("INSERT INTO client (id, id_utilisateur) VALUES (4, 12)");
        $db->exec("INSERT INTO plat (id, nom, prix, disponible) VALUES (9, 'Plat test', 2500, 1)");
        $db->exec('INSERT INTO panier (id_client) VALUES (4)');
        $db->exec('INSERT INTO panier_ligne (id_client, id_plat, quantite) VALUES (4, 9, 2)');

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'json'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) [
                'mode_livraison' => 'A_EMPORTER',
                'adresse_livraison' => '',
            ],
        ]);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === true
                        && $payload['montant_total'] === 5000
                        && (int) $payload['id_commande'] > 0;
                }),
                201
            );

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 12);
        $session->set('utilisateur_role', 2);
        $session->set('commande_csrf_token', 'valid-token');

        $previousToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        try {
            (new CommandeController($app, $db, $session))->creer();
        } finally {
            if ($previousToken === null) {
                unset($_SERVER['HTTP_X_CSRF_TOKEN']);
            } else {
                $_SERVER['HTTP_X_CSRF_TOKEN'] = $previousToken;
            }
        }

        $this->assertSame(1, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM commande'));
        $this->assertSame(2, (int) $this->fetchColumn($db, 'SELECT quantite FROM commande_ligne'));
        $this->assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM panier_ligne'));
    }

    /** @return array<string, array{int}> */
    public static function gestionnaireRoles(): array
    {
        return [
            'Gestionnaire' => [3],
            'Administrateur' => [4],
        ];
    }

    private function createDatabase(): SimplePdo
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
        $db->exec('CREATE TABLE statut (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec('CREATE TABLE mode_livraison (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec(
            'CREATE TABLE commande (
                id INTEGER PRIMARY KEY,
                id_client INTEGER,
                id_statut INTEGER,
                mode_livraison INTEGER,
                supprime_le TEXT,
                date_commande TEXT,
                montant_total INTEGER
            )'
        );

        return $db;
    }

    /** @return mixed */
    private function fetchColumn(SimplePdo $db, string $sql)
    {
        $stmt = $db->query($sql);
        if ($stmt === false) {
            self::fail('SQLite query failed.');
        }

        return $stmt->fetchColumn();
    }

    /** @return Engine&MockObject */
    private function createPageApp(): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render', 'request'])
            ->getMock();
        $app->method('get')->willReturn('/');
        $app->method('request')->willReturn((object) ['query' => (object) []]);

        return $app;
    }
}
