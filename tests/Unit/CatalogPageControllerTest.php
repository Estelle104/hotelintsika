<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CategorieController;
use App\Controller\PlatController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CatalogPageControllerTest extends TestCase
{
    public function testCategoryFormActionsCreateUpdateAndDeleteCategories(): void
    {
        $db = $this->createDatabase();
        $session = $this->createSession();

        $createApp = $this->createApp(['libelle' => 'Boissons', 'csrf_token' => 'valid-token']);
        $createApp->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire/categories?status=created');
        (new CategorieController($createApp, $db, $session))->pageStore();

        $categoryId = (int) $db->lastInsertId();
        self::assertSame('Boissons', $this->fetchColumn($db, 'SELECT libelle FROM categorie WHERE id = ' . $categoryId));

        $updateApp = $this->createApp(['libelle' => 'Jus', 'csrf_token' => 'valid-token']);
        $updateApp->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire/categories?status=updated');
        (new CategorieController($updateApp, $db, $session))->pageUpdate((string) $categoryId);
        self::assertSame('Jus', $this->fetchColumn($db, 'SELECT libelle FROM categorie WHERE id = ' . $categoryId));

        $deleteApp = $this->createApp(['csrf_token' => 'valid-token']);
        $deleteApp->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire/categories?status=deleted');
        (new CategorieController($deleteApp, $db, $session))->pageDelete((string) $categoryId);
        // Suppression logique : la ligne reste, supprime_le est rempli.
        self::assertSame($categoryId, (int) $this->fetchColumn($db, 'SELECT id FROM categorie WHERE id = ' . $categoryId));
        self::assertNotFalse($this->fetchColumn($db, 'SELECT supprime_le FROM categorie WHERE id = ' . $categoryId));
    }

    public function testPlatFormActionsCreateUpdateAndSoftDeletePlats(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO categorie (libelle) VALUES ('Plats')");
        $categoryId = (int) $db->lastInsertId();
        $session = $this->createSession();

        $createApp = $this->createApp([
            'nom' => 'Romazava',
            'prix' => '8000',
            'id_categorie' => (string) $categoryId,
            'descriptions' => 'Bouillon et brèdes',
            'disponible' => '1',
            'csrf_token' => 'valid-token',
        ]);
        $createApp->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire/plats?status=created');
        (new PlatController($createApp, $db, $session))->pageStore();

        $platId = (int) $db->lastInsertId();
        self::assertSame('Romazava', $this->fetchColumn($db, 'SELECT nom FROM plat WHERE id = ' . $platId));

        $updateApp = $this->createApp([
            'nom' => 'Romazava revisité',
            'prix' => '9000',
            'id_categorie' => (string) $categoryId,
            'descriptions' => 'Nouvelle description',
            'disponible' => '0',
            'csrf_token' => 'valid-token',
        ]);
        $updateApp->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire/plats?status=updated');
        (new PlatController($updateApp, $db, $session))->pageUpdate((string) $platId);

        $updated = $this->fetchRow($db, 'SELECT nom, prix, disponible FROM plat WHERE id = ' . $platId);
        self::assertIsArray($updated);
        self::assertSame('Romazava revisité', $updated['nom']);
        self::assertSame(9000, (int) $updated['prix']);
        self::assertSame(0, (int) $updated['disponible']);

        $deleteApp = $this->createApp(['csrf_token' => 'valid-token']);
        $deleteApp->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire/plats?status=deleted');
        (new PlatController($deleteApp, $db, $session))->pageDelete((string) $platId);
        self::assertNotFalse($this->fetchColumn($db, 'SELECT supprime_le FROM plat WHERE id = ' . $platId));
    }

    public function testFormActionsRejectInvalidCsrfTokens(): void
    {
        $db = $this->createDatabase();
        $session = $this->createSession();
        $app = $this->createApp(['libelle' => 'Invalid', 'csrf_token' => 'invalid-token']);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton CSRF invalide.');
        $app->expects($this->never())->method('redirect');

        (new CategorieController($app, $db, $session))->pageStore();

        self::assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM categorie'));
    }

    public function testCategoryCannotBeDeletedWhileUsedByAPlat(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO categorie (libelle) VALUES ('Plats')");
        $categoryId = (int) $db->lastInsertId();
        $db->prepare(
            'INSERT INTO plat (nom, prix, id_categorie) VALUES (?, ?, ?)'
        )->execute(['Romazava', 8000, $categoryId]);

        $app = $this->createApp(['csrf_token' => 'valid-token']);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/gestionnaire/categories?status=used');

        (new CategorieController($app, $db, $this->createSession()))->pageDelete((string) $categoryId);

        self::assertSame(1, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM categorie WHERE id = ' . $categoryId));
    }

    public function testListPagesRenderRowsLoadedFromDatabase(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO categorie (libelle) VALUES ('Plats')");
        $categoryId = (int) $db->lastInsertId();
        $db->prepare(
            'INSERT INTO plat (nom, prix, id_categorie, descriptions) VALUES (?, ?, ?, ?)'
        )->execute(['Romazava', 8000, $categoryId, 'Bouillon']);

        $platsApp = $this->createApp([], ['q' => 'Romazava']);
        $platsApp->expects($this->once())
            ->method('render')
            ->with(
                'gestionnaire/plats/index',
                $this->callback(static function (array $data): bool {
                    return count($data['plats']) === 1
                        && $data['plats'][0]['nom'] === 'Romazava'
                        && count($data['categories']) === 1;
                })
            );
        (new PlatController($platsApp, $db, $this->createSession()))->pageIndex();

        $categoriesApp = $this->createApp();
        $categoriesApp->expects($this->once())
            ->method('render')
            ->with(
                'gestionnaire/categories/index',
                $this->callback(static function (array $data): bool {
                    return count($data['categories']) === 1
                        && $data['categories'][0]['libelle'] === 'Plats'
                        && (int) $data['categories'][0]['nombre_plats'] === 1;
                })
            );
        (new CategorieController($categoriesApp, $db, $this->createSession()))->pageIndex();
    }

    public function testEditFormsLoadExistingRowsAndCategoryOptions(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO categorie (libelle) VALUES ('Plats')");
        $categoryId = (int) $db->lastInsertId();
        $db->prepare(
            'INSERT INTO plat (nom, prix, id_categorie) VALUES (?, ?, ?)'
        )->execute(['Romazava', 8000, $categoryId]);
        $platId = (int) $db->lastInsertId();

        $platApp = $this->createApp();
        $platApp->expects($this->once())
            ->method('render')
            ->with(
                'gestionnaire/plats/form',
                $this->callback(static function (array $data) use ($categoryId, $platId): bool {
                    return $data['isEdit'] === true
                        && (int) $data['plat']['id'] === $platId
                        && (int) $data['plat']['id_categorie'] === $categoryId
                        && count($data['categories']) === 1;
                })
            );
        (new PlatController($platApp, $db, $this->createSession()))->pageEdit((string) $platId);

        $categoryApp = $this->createApp();
        $categoryApp->expects($this->once())
            ->method('render')
            ->with(
                'gestionnaire/categories/form',
                $this->callback(static function (array $data) use ($categoryId): bool {
                    return $data['isEdit'] === true
                        && (int) $data['categorie']['id'] === $categoryId
                        && $data['categorie']['libelle'] === 'Plats';
                })
            );
        (new CategorieController($categoryApp, $db, $this->createSession()))->pageEdit((string) $categoryId);
    }

    public function testAvailabilityCanBeUpdatedWithAStringRouteId(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO categorie (libelle) VALUES ('Plats')");
        $categoryId = (int) $db->lastInsertId();
        $db->prepare(
            'INSERT INTO plat (nom, prix, id_categorie, disponible) VALUES (?, ?, ?, ?)'
        )->execute(['Romazava', 8000, $categoryId, 1]);
        $platId = (int) $db->lastInsertId();
        $app = $this->createApp(['disponible' => '0']);
        $app->expects($this->once())
            ->method('json')
            ->with($this->callback(static function (array $payload): bool {
                return $payload['success'] === true && $payload['disponible'] === 0;
            }));
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', 3);
        $session->set('catalogue_csrf_token', 'valid-token');
        $previousToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        try {
            (new PlatController($app, $db, $session))->updateDisponibilite((string) $platId);
        } finally {
            if ($previousToken === null) {
                unset($_SERVER['HTTP_X_CSRF_TOKEN']);
            } else {
                $_SERVER['HTTP_X_CSRF_TOKEN'] = $previousToken;
            }
        }

        self::assertSame(
            0,
            (int) $this->fetchColumn($db, 'SELECT disponible FROM plat WHERE id = ' . $platId)
        );
    }

    /**
     * @param array<string,string> $data
     * @param array<string,string> $query
     * @return Engine&MockObject
     */
    private function createApp(array $data = [], array $query = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'render', 'redirect', 'json', 'halt'])
            ->getMock();

        $app->method('get')->willReturn('/');
        $request = (object) [
            'data' => (object) $data,
            'query' => (object) $query,
        ];
        $app->method('request')->willReturn($request);

        return $app;
    }

    private function createSession(): Session
    {
        $session = $this->getMockBuilder(Session::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get', 'set'])
            ->getMock();

        $session->method('get')->willReturnCallback(static function (string $key): ?string {
            return $key === 'catalogue_csrf_token' ? 'valid-token' : null;
        });

        return $session;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $db->exec('PRAGMA foreign_keys = ON');
        $db->exec('CREATE TABLE categorie (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle VARCHAR(50) NOT NULL UNIQUE, supprime_le TEXT)');
        $db->exec(
            'CREATE TABLE plat (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom VARCHAR(100) NOT NULL,
                prix INTEGER NOT NULL,
                id_categorie INTEGER NOT NULL REFERENCES categorie(id),
                descriptions VARCHAR(255),
                photo_url VARCHAR(255),
                disponible INTEGER NOT NULL DEFAULT 1,
                stock INTEGER,
                supprime_le TEXT
            )'
        );
        $db->exec('CREATE TABLE panier_ligne (id_client INTEGER NOT NULL, id_plat INTEGER NOT NULL, quantite INTEGER NOT NULL)');
        $db->exec('CREATE TABLE commande_ligne (id INTEGER PRIMARY KEY AUTOINCREMENT, id_commande INTEGER NOT NULL, id_plat INTEGER NOT NULL, quantite INTEGER NOT NULL, prix_unitaire INTEGER NOT NULL)');

        return $db;
    }

    /**
     * @return mixed
     */
    private function fetchColumn(SimplePdo $db, string $sql)
    {
        $stmt = $db->query($sql);
        if ($stmt === false) {
            self::fail('SQLite query failed.');
        }

        return $stmt->fetchColumn();
    }

    /**
     * @return array<string,mixed>
     */
    private function fetchRow(SimplePdo $db, string $sql): array
    {
        $stmt = $db->query($sql);
        if ($stmt === false) {
            self::fail('SQLite query failed.');
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($row)) {
            self::fail('Expected a database row.');
        }

        return $row;
    }
}
