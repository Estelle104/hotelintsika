<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\ProfileController;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PHPUnit\Framework\TestCase;

class ProfileControllerTest extends TestCase
{
    public function testProfileUpdateIgnoresSubmittedRole(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL,
                mot_de_passe_hash TEXT NOT NULL,
                id_role INTEGER NOT NULL,
                actif INTEGER NOT NULL DEFAULT 1
            )'
        );
        $db->exec(
            'CREATE TABLE client (
                id INTEGER PRIMARY KEY,
                id_utilisateur INTEGER,
                nom TEXT,
                email TEXT
            )'
        );
        $db->exec(
            "INSERT INTO utilisateur
             (id, nom, email, mot_de_passe_hash, id_role)
             VALUES (7, 'Ancien Nom', 'ancien@example.com', 'hash', 2)"
        );
        $db->exec(
            "INSERT INTO client (id, id_utilisateur, nom, email)
             VALUES (1, 7, 'Ancien Nom', 'ancien@example.com')"
        );

        $requestData = new class {
            /** @return array<string, string> */
            public function getData(): array
            {
                return [
                    'csrf_token' => 'profil-token',
                    'nom' => 'Nouveau Nom',
                    'email' => 'nouveau@example.com',
                    'id_role' => '4',
                    'role' => 'Administrateur',
                ];
            }
        };

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => $requestData]);
        $app->expects($this->once())->method('redirect')->with('/profil');

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 7);
        $session->set('profil_csrf_token', 'profil-token');

        $controller = new ProfileController(
            $app,
            new Config(['app' => ['env' => 'testing', 'debug' => true]]),
            $db,
            $session
        );
        $controller->update();

        $stmt = $db->prepare('SELECT nom, email, id_role FROM utilisateur WHERE id = 7');
        $stmt->execute();
        $utilisateur = $stmt->fetch(\PDO::FETCH_ASSOC);

        $this->assertIsArray($utilisateur);
        $this->assertSame('Nouveau Nom', $utilisateur['nom']);
        $this->assertSame('nouveau@example.com', $utilisateur['email']);
        $this->assertSame(2, (int) $utilisateur['id_role']);
    }

    public function testProfilePasswordRequiresOldPassword(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                mot_de_passe_hash TEXT NOT NULL,
                id_role INTEGER NOT NULL
            )'
        );
        $db->prepare(
            'INSERT INTO utilisateur (id, mot_de_passe_hash, id_role) VALUES (?, ?, ?)'
        )->execute([7, password_hash('ancien-bon', PASSWORD_DEFAULT), 2]);

        $requestData = new class {
            /** @return array<string, string> */
            public function getData(): array
            {
                return [
                    'csrf_token' => 'profil-token',
                    'ancien_mot_de_passe' => 'ancien-faux',
                    'nouveau_mot_de_passe' => 'nouveau-mot-de-passe',
                    'confirmation_mot_de_passe' => 'nouveau-mot-de-passe',
                ];
            }
        };
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => $requestData]);
        $app->expects($this->once())->method('redirect')->with('/profil');

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 7);
        $session->set('profil_csrf_token', 'profil-token');

        (new ProfileController(
            $app,
            new Config(['app' => ['env' => 'testing', 'debug' => true]]),
            $db,
            $session
        ))->updatePassword();

        $stmt = $db->prepare('SELECT mot_de_passe_hash FROM utilisateur WHERE id = 7');
        $stmt->execute();
        $hash = $stmt->fetchColumn();
        $this->assertIsString($hash);
        $this->assertTrue(password_verify('ancien-bon', $hash));
        $this->assertFalse(password_verify('nouveau-mot-de-passe', $hash));
    }
}
