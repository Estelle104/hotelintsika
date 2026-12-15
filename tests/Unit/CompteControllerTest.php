<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\CompteController;
use App\Utils\UserRole;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class CompteControllerTest extends TestCase
{
    public function testModifierPreferencesEnregistreLangueEtNotifications(): void
    {
        $db = $this->createDatabase();
        $session = $this->sessionClient();
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'langue' => 'en',
            'notifications' => '0',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'compte/mon-compte',
                $this->callback(static function (array $data): bool {
                    return $data['preference']['langue'] === 'en'
                        && $data['preference']['notifications'] === 0
                        && $data['message'] === 'Préférences enregistrées.';
                })
            );

        (new CompteController($app, $db, $session))->modifierPreferences();

        $stmt = $db->prepare('SELECT langue, notifications FROM preference_utilisateur WHERE id_utilisateur = 10');
        $stmt->execute();
        $ligne = $stmt->fetch(\PDO::FETCH_ASSOC);

        $this->assertIsArray($ligne);
        $this->assertSame('en', $ligne['langue']);
        $this->assertSame(0, (int) $ligne['notifications']);
    }

    public function testModifierMotDePasseRefuseUnAncienMotDePasseIncorrect(): void
    {
        $db = $this->createDatabase();
        $hashAvant = $this->hashActuel($db);
        $session = $this->sessionClient();
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'ancien_mdp' => 'mauvais-mot-de-passe',
            'nouveau_mdp' => 'nouveau-mot-de-passe',
            'confirmation' => 'nouveau-mot-de-passe',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'compte/mon-compte',
                $this->callback(static function (array $data): bool {
                    return str_contains((string) $data['erreur'], 'ancien mot de passe est incorrect');
                })
            );

        (new CompteController($app, $db, $session))->modifierMotDePasse();

        $this->assertSame($hashAvant, $this->hashActuel($db));
    }

    public function testModifierMotDePasseAccepteLeNouveauMotDePasse(): void
    {
        $db = $this->createDatabase();
        $session = $this->sessionClient();
        $app = $this->createApp([
            'csrf_token' => 'valid-token',
            'ancien_mdp' => 'ancien-mot-de-passe',
            'nouveau_mdp' => 'nouveau-mot-de-passe',
            'confirmation' => 'nouveau-mot-de-passe',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'compte/mon-compte',
                $this->callback(static function (array $data): bool {
                    return $data['message'] === 'Mot de passe modifié.';
                })
            );

        (new CompteController($app, $db, $session))->modifierMotDePasse();

        $this->assertTrue(password_verify('nouveau-mot-de-passe', $this->hashActuel($db)));
    }

    private function sessionClient(): Session
    {
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', UserRole::CLIENT);
        $session->set('compte_csrf_token', 'valid-token');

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
            ->addMethods(['request', 'render', 'redirect', 'halt'])
            ->getMock();
        $app->method('get')->willReturn('/');
        $app->method('request')->willReturn((object) [
            'data' => (object) $data,
            'query' => (object) [],
        ]);

        return $app;
    }

    private function createDatabase(): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL,
                mot_de_passe_hash TEXT NOT NULL,
                id_role INTEGER NOT NULL,
                actif INTEGER NOT NULL DEFAULT 1,
                email_verified_at TEXT,
                email_en_attente TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE client (
                id INTEGER PRIMARY KEY,
                id_utilisateur INTEGER,
                nom TEXT,
                email TEXT,
                supprime_le TEXT
            )'
        );
        $db->exec(
            'CREATE TABLE preference_utilisateur (
                id_utilisateur INTEGER PRIMARY KEY,
                langue TEXT NOT NULL DEFAULT \'fr\',
                notifications INTEGER NOT NULL DEFAULT 1,
                maj_le TEXT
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
        $stmt = $db->prepare(
            'INSERT INTO utilisateur (id, nom, email, mot_de_passe_hash, id_role)
             VALUES (10, \'Client Test\', \'client@example.com\', ?, 2)'
        );
        $stmt->execute([password_hash('ancien-mot-de-passe', PASSWORD_DEFAULT)]);

        return $db;
    }

    private function hashActuel(SimplePdo $db): string
    {
        $stmt = $db->prepare('SELECT mot_de_passe_hash FROM utilisateur WHERE id = 10');
        $stmt->execute();

        return (string) $stmt->fetchColumn();
    }
}
