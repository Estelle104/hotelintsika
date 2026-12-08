<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PanierController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PanierControllerTest extends TestCase
{
    public function testOnlyAClientCanAccessTheCart(): void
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
        $session->set('utilisateur_role', 3);

        $controller = new PanierController(
            $app,
            $this->createMock(SimplePdo::class),
            $session
        );
        $controller->index();
    }

    public function testClientCanUpdateCartQuantity(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE client (id INTEGER PRIMARY KEY, id_utilisateur INTEGER, supprime_le TEXT)');
        $db->exec(
            'CREATE TABLE plat (
                id INTEGER PRIMARY KEY,
                disponible INTEGER NOT NULL,
                supprime_le TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE panier_ligne (
                id_client INTEGER,
                id_plat INTEGER,
                quantite INTEGER,
                PRIMARY KEY (id_client, id_plat)
            )'
        );
        $db->exec("INSERT INTO client (id, id_utilisateur) VALUES (4, 12)");
        $db->exec('INSERT INTO plat (id, disponible) VALUES (9, 1)');
        $db->exec('INSERT INTO panier_ligne (id_client, id_plat, quantite) VALUES (4, 9, 1)');

        $app = $this->createApiApp((object) ['quantite' => '3']);
        $app->expects($this->once())
            ->method('json')
            ->with($this->callback(static function (array $payload): bool {
                return $payload['success'] === true;
            }));

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 12);
        $session->set('utilisateur_role', 2);
        $session->set('commande_csrf_token', 'valid-token');

        $previousToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        try {
            (new PanierController($app, $db, $session))->modifier('9');
        } finally {
            if ($previousToken === null) {
                unset($_SERVER['HTTP_X_CSRF_TOKEN']);
            } else {
                $_SERVER['HTTP_X_CSRF_TOKEN'] = $previousToken;
            }
        }

        $this->assertSame(
            3,
            (int) $this->fetchColumn(
                $db,
                'SELECT quantite FROM panier_ligne WHERE id_client = 4 AND id_plat = 9'
            )
        );
    }

    /** @return Engine&MockObject */
    private function createApiApp(object $data): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'json'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => $data]);

        return $app;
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
}
