<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\UtilisateurController;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class UtilisateurControllerTest extends TestCase
{
    public function testChangerRoleMetAJourEtJournalise(): void
    {
        $db = $this->createDatabase();
        $session = $this->sessionAdministrateur();
        $app = $this->createApp(['csrf_token' => 'valid-token', 'id_role' => 3]);

        (new UtilisateurController($app, $db, $session))->changerRole('2');

        $this->assertSame(3, (int) $this->valeur($db, 'SELECT id_role FROM utilisateur WHERE id = 2'));
        $this->assertSame(
            'role_modifie',
            $this->valeur($db, "SELECT action FROM journal_actions WHERE action = 'role_modifie'")
        );
        $this->assertStringContainsString('mis à jour', (string) $session->get('utilisateurs_message'));
    }

    public function testRefuseDeModifierSonPropreRole(): void
    {
        $db = $this->createDatabase();
        $session = $this->sessionAdministrateur();
        $app = $this->createApp(['csrf_token' => 'valid-token', 'id_role' => 2]);

        (new UtilisateurController($app, $db, $session))->changerRole('10');

        $this->assertSame(4, (int) $this->valeur($db, 'SELECT id_role FROM utilisateur WHERE id = 10'));
        $this->assertStringContainsString('propre rôle', (string) $session->get('utilisateurs_erreur'));
    }

    public function testRefuseDeRetirerLeDernierAdministrateurActif(): void
    {
        $db = $this->createDatabase();
        // L'administrateur de session (10) est inactif en base : le compte 11
        // est donc le dernier administrateur actif.
        $db->exec('UPDATE utilisateur SET actif = 0 WHERE id = 10');
        $session = $this->sessionAdministrateur();
        $app = $this->createApp(['csrf_token' => 'valid-token', 'id_role' => 2]);

        (new UtilisateurController($app, $db, $session))->changerRole('11');

        $this->assertSame(4, (int) $this->valeur($db, 'SELECT id_role FROM utilisateur WHERE id = 11'));
        $this->assertStringContainsString('dernier administrateur', (string) $session->get('utilisateurs_erreur'));
    }

    public function testBasculerActifDesactivePuisJournalise(): void
    {
        $db = $this->createDatabase();
        $session = $this->sessionAdministrateur();
        $app = $this->createApp(['csrf_token' => 'valid-token']);

        (new UtilisateurController($app, $db, $session))->basculerActif('2');

        $this->assertSame(0, (int) $this->valeur($db, 'SELECT actif FROM utilisateur WHERE id = 2'));
        $this->assertSame(
            'compte_desactive',
            $this->valeur($db, "SELECT action FROM journal_actions WHERE action = 'compte_desactive'")
        );
    }

    private function sessionAdministrateur(): Session
    {
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', UserRole::ADMINISTRATEUR);
        $session->set('catalogue_csrf_token', 'valid-token');

        return $session;
    }

    /**
     * @param array<string,mixed> $data
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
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
        $db->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->exec(
            "INSERT INTO roles (id, libelle) VALUES
                (1, 'Visiteur'), (2, 'Client'), (3, 'Gestionnaire'), (4, 'Administrateur')"
        );
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL,
                id_role INTEGER NOT NULL,
                actif INTEGER NOT NULL DEFAULT 1,
                cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )'
        );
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
            "INSERT INTO utilisateur (id, nom, email, id_role, actif) VALUES
                (2, 'Client Test', 'client@example.com', 2, 1),
                (10, 'Admin Session', 'admin@example.com', 4, 1),
                (11, 'Admin Seul Actif', 'admin2@example.com', 4, 1)"
        );

        return $db;
    }

    private function valeur(SimplePdo $db, string $sql): mixed
    {
        $stmt = $db->prepare($sql);
        $stmt->execute();

        return $stmt->fetchColumn();
    }
}
