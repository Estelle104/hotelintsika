<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CaisseController;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;

class CaisseControllerTest extends TestCase
{
    public function testOutflowCreatesMovementAndReducesBalance(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE caisse (id INTEGER PRIMARY KEY, libelle TEXT, montant INTEGER)');
        $db->exec('CREATE TABLE type_mvt_argent (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT)');
        $db->exec(
            'CREATE TABLE mvt_caisse (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                libelle TEXT,
                montant INTEGER,
                id_caisse INTEGER,
                id_type_mvt_argent INTEGER
            )'
        );
        $db->exec("INSERT INTO caisse (id, libelle, montant) VALUES (1, 'Principale', 1000)");

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'json'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) [
                'type' => 'SORTIE',
                'libelle' => 'Achat fournitures',
                'montant' => 300,
            ],
        ]);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === true
                        && $payload['solde'] === 700
                        && $payload['type'] === 'SORTIE';
                }),
                201
            );

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 1);
        $session->set('utilisateur_role', UserRole::GESTIONNAIRE);

        $controller = new CaisseController($app, $db, $session);
        $controller->enregistrerMouvement(1);

        $this->assertSame(700, (int) $this->query($db, 'SELECT montant FROM caisse WHERE id = 1')->fetchColumn());
        $movement = $this->query(
            $db,
            'SELECT montant, id_type_mvt_argent FROM mvt_caisse'
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertIsArray($movement);
        $this->assertSame(300, (int) $movement['montant']);
        $this->assertSame(1, (int) $movement['id_type_mvt_argent']);
    }

    public function testOutflowCannotEmptyOrOverdrawTheCashbox(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE caisse (id INTEGER PRIMARY KEY, libelle TEXT, montant INTEGER)');
        $db->exec('CREATE TABLE type_mvt_argent (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle TEXT)');
        $db->exec(
            'CREATE TABLE mvt_caisse (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                libelle TEXT,
                montant INTEGER,
                id_caisse INTEGER,
                id_type_mvt_argent INTEGER
            )'
        );
        $db->exec("INSERT INTO caisse (id, libelle, montant) VALUES (1, 'Principale', 1000)");

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'json'])
            ->getMock();
        $app->method('request')->willReturn((object) [
            'data' => (object) [
                'type' => 'SORTIE',
                'libelle' => 'Retrait',
                'montant' => 1000,
            ],
        ]);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === false;
                }),
                409
            );

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 1);
        $session->set('utilisateur_role', UserRole::ADMINISTRATEUR);

        $controller = new CaisseController($app, $db, $session);
        $controller->enregistrerMouvement(1);

        $this->assertSame(1000, (int) $this->query($db, 'SELECT montant FROM caisse WHERE id = 1')->fetchColumn());
        $this->assertSame(0, (int) $this->query($db, 'SELECT COUNT(*) FROM mvt_caisse')->fetchColumn());
    }

    private function query(SimplePdo $db, string $sql): PDOStatement
    {
        $stmt = $db->query($sql);
        $this->assertNotFalse($stmt);

        return $stmt;
    }
}
