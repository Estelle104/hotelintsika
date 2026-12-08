<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CommandeController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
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
        $db->exec('CREATE TABLE client (id INTEGER PRIMARY KEY, nom TEXT)');
        $db->exec('CREATE TABLE statut (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec('CREATE TABLE mode_livraison (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec(
            'CREATE TABLE commande (
                id INTEGER PRIMARY KEY,
                id_client INTEGER,
                id_statut INTEGER,
                mode_livraison INTEGER,
                supprime_le TEXT,
                date_commande TEXT
            )'
        );

        return $db;
    }
}
