<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CommandeController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CommandeControllerTest extends TestCase
{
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

    /** @return Engine&MockObject */
    private function createPageApp(): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['render'])
            ->getMock();
        $app->method('get')->willReturn('/');

        return $app;
    }
}
