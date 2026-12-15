<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ModeLivraisonController;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class ModeLivraisonControllerTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        parent::tearDown();
    }

    public function testStoreCreeUnMode(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp(['libelle' => 'LIVRAISON']);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === true;
                }),
                201
            );

        $this->avecCsrf(static function () use ($app, $db): void {
            (new ModeLivraisonController($app, $db, self::sessionGestionnaire()))->store();
        });

        $this->assertSame(1, (int) $this->valeur($db, "SELECT COUNT(*) FROM mode_livraison WHERE libelle = 'LIVRAISON'"));
    }

    public function testDeleteRefuseUnModeEncoreUtilise(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO commande (id, mode_livraison) VALUES (1, 1)");
        $app = $this->createApp([]);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === false
                        && str_contains((string) $payload['message'], 'encore utilisé');
                }),
                409
            );

        $this->avecCsrf(static function () use ($app, $db): void {
            (new ModeLivraisonController($app, $db, self::sessionGestionnaire()))->delete(1);
        });

        $this->assertSame(1, (int) $this->valeur($db, 'SELECT COUNT(*) FROM mode_livraison WHERE id = 1'));
    }

    public function testDeleteSupprimeUnModeInutilise(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp([]);
        $app->expects($this->once())
            ->method('json')
            ->with($this->callback(static function (array $payload): bool {
                return $payload['success'] === true;
            }));

        $this->avecCsrf(static function () use ($app, $db): void {
            (new ModeLivraisonController($app, $db, self::sessionGestionnaire()))->delete(1);
        });

        $this->assertSame(0, (int) $this->valeur($db, 'SELECT COUNT(*) FROM mode_livraison WHERE id = 1'));
    }

    public function testClientNePeutPasCreerDeMode(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp(['libelle' => 'LIVRAISON']);
        $app->expects($this->once())
            ->method('json')
            ->with($this->callback(static function (array $payload): bool {
                return $payload['success'] === false;
            }), 403);

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 22);
        $session->set('utilisateur_role', UserRole::CLIENT);
        $session->set('catalogue_csrf_token', 'valid-token');

        $this->avecCsrf(static function () use ($app, $db, $session): void {
            (new ModeLivraisonController($app, $db, $session))->store();
        });
    }

    private static function sessionGestionnaire(): Session
    {
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 30);
        $session->set('utilisateur_role', UserRole::GESTIONNAIRE);
        $session->set('catalogue_csrf_token', 'valid-token');

        return $session;
    }

    private function avecCsrf(\Closure $action): void
    {
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        try {
            $action();
        } finally {
            unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        }
    }

    /**
     * @param array<string,mixed> $data
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createApp(array $data): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'json'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => (object) $data]);

        return $app;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE mode_livraison (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT NOT NULL UNIQUE)');
        $db->exec('CREATE TABLE commande (id INTEGER PRIMARY KEY, mode_livraison INTEGER)');
        $db->exec("INSERT INTO mode_livraison (id, libelle) VALUES (1, 'SUR_PLACE')");

        return $db;
    }

    private function valeur(SimplePdo $db, string $sql): mixed
    {
        $stmt = $db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchColumn();
    }
}
