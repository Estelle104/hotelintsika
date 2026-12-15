<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CorbeilleController;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CorbeilleControllerTest extends TestCase
{
    public function testSuppressionDefinitiveDElementSansDonneesLiees(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp(['table' => 'plat', 'id' => '7', 'csrf_token' => 'valid-token']);
        $app->expects($this->once())->method('redirect');

        (new CorbeilleController($app, $db, $this->sessionAdmin()))->supprimerDefinitif();

        $this->assertSame(0, (int) $this->valeur($db, 'SELECT COUNT(*) FROM plat WHERE id = 7'));
        $this->assertSame(
            'element_supprime_definitivement',
            $this->valeur($db, "SELECT action FROM journal_actions WHERE action = 'element_supprime_definitivement'")
        );
    }

    public function testSuppressionDefinitiveRefuseeSiDonneesLiees(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp(['table' => 'plat', 'id' => '8', 'csrf_token' => 'valid-token']);
        $app->expects($this->once())
            ->method('halt')
            ->with(409, $this->callback(static function ($message): bool {
                return is_string($message) && str_contains($message, 'lignes de commande');
            }));

        (new CorbeilleController($app, $db, $this->sessionAdmin()))->supprimerDefinitif();

        $this->assertSame(1, (int) $this->valeur($db, 'SELECT COUNT(*) FROM plat WHERE id = 8'));
    }

    public function testSuppressionDefinitiveSansCsrfEstRefusee(): void
    {
        $db = $this->createDatabase();
        $app = $this->createApp(['table' => 'plat', 'id' => '7', 'csrf_token' => 'mauvais-jeton']);
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton CSRF invalide.');

        (new CorbeilleController($app, $db, $this->sessionAdmin()))->supprimerDefinitif();

        $this->assertSame(1, (int) $this->valeur($db, 'SELECT COUNT(*) FROM plat WHERE id = 7'));
    }

    private function sessionAdmin(): Session
    {
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', UserRole::ADMINISTRATEUR);
        $session->set('catalogue_csrf_token', 'valid-token');

        return $session;
    }

    /**
     * @param array<string,mixed> $data
     * @return Engine&MockObject
     */
    private function createApp(array $data): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('get')->willReturn('/');
        $app->method('request')->willReturn((object) ['data' => (object) $data]);

        return $app;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE plat (id INTEGER PRIMARY KEY, nom TEXT, supprime_le TEXT)');
        $db->exec('CREATE TABLE client (id INTEGER PRIMARY KEY, nom TEXT, supprime_le TEXT)');
        $db->exec('CREATE TABLE commande (id INTEGER PRIMARY KEY, supprime_le TEXT)');
        $db->exec('CREATE TABLE commande_ligne (id INTEGER PRIMARY KEY, id_commande INTEGER, id_plat INTEGER)');
        $db->exec('CREATE TABLE panier_ligne (id_client INTEGER, id_plat INTEGER)');
        $db->exec('CREATE TABLE panier (id_client INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE paiement (id INTEGER PRIMARY KEY, id_commande INTEGER)');
        $db->exec('CREATE TABLE histo_commande (id INTEGER PRIMARY KEY, id_commande INTEGER)');
        $db->exec(
            'CREATE TABLE journal_actions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_utilisateur INTEGER,
                action TEXT NOT NULL,
                cible_type TEXT,
                cible_id INTEGER,
                details TEXT,
                cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
        $db->exec(
            "INSERT INTO plat (id, nom, supprime_le) VALUES
                (7, 'Plat libre', '2026-12-01 00:00:00'),
                (8, 'Plat lié', '2026-12-01 00:00:00')"
        );
        $db->exec('INSERT INTO commande_ligne (id_commande, id_plat) VALUES (1, 8)');

        return $db;
    }

    private function valeur(SimplePdo $db, string $sql): mixed
    {
        $stmt = $db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchColumn();
    }
}
