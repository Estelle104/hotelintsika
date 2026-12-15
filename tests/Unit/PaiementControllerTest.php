<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\PaiementController;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PDOStatement;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class PaiementControllerTest extends TestCase
{
    public function testFullPaymentCreatesCashEntryAndUpdatesCurrentBalance(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp([
            'id_commande' => 1,
            'montant' => 2500,
            'id_caisse' => 1,
        ]);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === true
                        && $payload['statut'] === 'CONFIRMEE'
                        && $payload['mouvement_caisse'] === true;
                }),
                201
            );

        $session = $this->createClientSession();
        $controller = new PaiementController($app, $db, $session);
        $controller->store();

        $payment = $this->query(
            $db,
            'SELECT id_commande, id_statut, montant, paye_par FROM paiement'
        )->fetch(PDO::FETCH_ASSOC);
        $balance = $this->query($db, 'SELECT montant FROM caisse WHERE id = 1')->fetchColumn();
        $movement = $this->query(
            $db,
            'SELECT montant, id_caisse, id_type_mvt_argent FROM mvt_caisse'
        )->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($payment);
        $this->assertSame(1, (int) $payment['id_commande']);
        $this->assertSame(1, (int) $payment['id_statut']);
        $this->assertSame(2500, (int) $payment['montant']);
        $this->assertSame('Client Test', $payment['paye_par']);
        $this->assertSame(3500, (int) $balance);
        $this->assertIsArray($movement);
        $this->assertSame(2500, (int) $movement['montant']);
        $this->assertSame(1, (int) $movement['id_caisse']);
        $this->assertSame(1, (int) $movement['id_type_mvt_argent']);
    }

    public function testPartialPaymentIsRejectedWithoutWritingRecords(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp([
            'id_commande' => 1,
            'montant' => 1000,
            'id_caisse' => 1,
        ]);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === false;
                }),
                400
            );

        $controller = new PaiementController($app, $db, $this->createClientSession());
        $controller->store();

        $this->assertSame(0, (int) $this->query($db, 'SELECT COUNT(*) FROM paiement')->fetchColumn());
        $this->assertSame(0, (int) $this->query($db, 'SELECT COUNT(*) FROM mvt_caisse')->fetchColumn());
        $this->assertSame(1000, (int) $this->query($db, 'SELECT montant FROM caisse WHERE id = 1')->fetchColumn());
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE client (id INTEGER PRIMARY KEY, id_utilisateur INTEGER, supprime_le TEXT)');
        $db->exec('CREATE TABLE commande (id INTEGER PRIMARY KEY, id_client INTEGER, montant_total INTEGER, supprime_le TEXT)');
        $db->exec('CREATE TABLE statut (id INTEGER PRIMARY KEY, libelle TEXT)');
        $db->exec(
            'CREATE TABLE paiement (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_commande INTEGER,
                cree_le TEXT DEFAULT CURRENT_TIMESTAMP,
                id_statut INTEGER,
                montant INTEGER,
                paye_par TEXT
            )'
        );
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
        $db->exec("INSERT INTO client (id, id_utilisateur) VALUES (10, 22)");
        $db->exec("INSERT INTO commande (id, id_client, montant_total) VALUES (1, 10, 2500)");
        $db->exec("INSERT INTO statut (id, libelle) VALUES (1, 'CONFIRMEE')");
        $db->exec("INSERT INTO caisse (id, libelle, montant) VALUES (1, 'Principale', 1000)");

        return $db;
    }

    /**
     * @param array<string, mixed> $data
     * @return Engine&MockObject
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

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);
        parent::tearDown();
    }

    private function createClientSession(): Session
    {
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 22);
        $session->set('utilisateur_role', UserRole::CLIENT);
        $session->set('utilisateur_nom', 'Client Test');
        $session->set('commande_csrf_token', 'valid-token');
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        return $session;
    }

    public function testManagerCanRecordPaymentForAClientOrder(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp([
            'id_commande' => 1,
            'montant' => 2500,
        ]);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === true && $payload['mouvement_caisse'] === false;
                }),
                201
            );

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 30);
        $session->set('utilisateur_role', UserRole::GESTIONNAIRE);
        $session->set('utilisateur_nom', 'Gestionnaire Test');
        $session->set('catalogue_csrf_token', 'valid-token');
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'valid-token';

        (new PaiementController($app, $db, $session))->store();

        $payment = $this->query(
            $db,
            'SELECT montant, paye_par FROM paiement'
        )->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($payment);
        $this->assertSame(2500, (int) $payment['montant']);
        $this->assertSame('Gestionnaire Test', $payment['paye_par']);
    }

    public function testStoreRejectsMissingCsrfToken(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp([
            'id_commande' => 1,
            'montant' => 2500,
        ]);
        $app->expects($this->once())
            ->method('json')
            ->with(
                $this->callback(static function (array $payload): bool {
                    return $payload['success'] === false
                        && str_contains((string) $payload['message'], 'CSRF');
                }),
                403
            );

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 22);
        $session->set('utilisateur_role', UserRole::CLIENT);
        $session->set('utilisateur_nom', 'Client Test');
        unset($_SERVER['HTTP_X_CSRF_TOKEN']);

        (new PaiementController($app, $db, $session))->store();

        $this->assertSame(0, (int) $this->query($db, 'SELECT COUNT(*) FROM paiement')->fetchColumn());
    }

    private function query(SimplePdo $db, string $sql): PDOStatement
    {
        $stmt = $db->query($sql);
        $this->assertNotFalse($stmt);

        return $stmt;
    }
}
