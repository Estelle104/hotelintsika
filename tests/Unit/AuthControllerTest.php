<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\TestCase;

class AuthControllerTest extends TestCase
{
    public function testInscriptionUsesSqliteSchemaAndHashesPassword(): void
    {
        $db = new SimplePdo('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $db->exec('CREATE TABLE roles (id INTEGER PRIMARY KEY, libelle TEXT NOT NULL)');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe_hash TEXT NOT NULL,
                id_role INTEGER NOT NULL REFERENCES roles(id)
            )'
        );
        $db->exec("INSERT INTO roles (id, libelle) VALUES (2, 'responsable')");

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = new Session(['start_session' => false]);
        $controller = new AuthController($app, $db, $session);

        $message = $controller->inscription('Rojo', 'Estelle', 'estelle@example.com', 'secret');
        $stmt = $db->prepare(
            'SELECT nom, email, mot_de_passe_hash, id_role FROM utilisateur WHERE email = ?'
        );
        $stmt->execute(['estelle@example.com']);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertSame('Utilisateur Rojo Estelle avec id = 1 créé avec succès', $message);
        $this->assertSame('Rojo Estelle', $utilisateur['nom']);
        $this->assertSame('estelle@example.com', $utilisateur['email']);
        $this->assertSame(2, (int) $utilisateur['id_role']);
        $this->assertTrue(password_verify('secret', $utilisateur['mot_de_passe_hash']));
    }

    public function testInscriptionRejectsMissingFields(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->getMock();
        $session = new Session(['start_session' => false]);
        $controller = new AuthController($app, $db, $session);

        $this->assertSame(
            'Veuillez remplir tous les champs',
            $controller->inscription('Rojo', '', 'estelle@example.com', 'secret')
        );
    }
}
