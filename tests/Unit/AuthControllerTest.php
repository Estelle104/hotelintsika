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
    public function testInscriptionAssignsTheClientRoleFromTheSeedOrder(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE roles (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                libelle TEXT NOT NULL UNIQUE
            )'
        );
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                nom TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                mot_de_passe_hash TEXT NOT NULL,
                id_role INTEGER NOT NULL,
                actif INTEGER NOT NULL DEFAULT 1
            )'
        );
        $db->exec(
            'CREATE TABLE client (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_utilisateur INTEGER NOT NULL,
                nom TEXT NOT NULL,
                email TEXT NOT NULL
            )'
        );
        $db->exec(
            "INSERT INTO roles (libelle) VALUES
                ('Visiteur'), ('Client'), ('Gestionnaire'), ('Administrateur')"
        );

        $data = [
            'nom' => 'Rojo',
            'prenom' => 'Estelle',
            'email' => 'estelle@example.com',
            'mdp' => 'mot-de-passe-test',
        ];
        $requestData = new class ($data) {
            /** @var array<string, string> */
            private array $data;

            /** @param array<string, string> $data */
            public function __construct(array $data)
            {
                $this->data = $data;
            }

            /** @return array<string, string> */
            public function getData(): array
            {
                return $this->data;
            }
        };
        $request = (object) ['data' => $requestData];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->expects($this->once())
            ->method('request')
            ->willReturn($request);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/login');

        $controller = new AuthController(
            $app,
            $db,
            new Session(['start_session' => false])
        );
        $controller->inscription();

        $stmt = $db->prepare(
            'SELECT utilisateur.id_role, roles.libelle
             FROM utilisateur
             JOIN roles ON roles.id = utilisateur.id_role
             WHERE utilisateur.email = ?',
        );
        $stmt->execute(['estelle@example.com']);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($utilisateur);
        $this->assertSame(2, (int) $utilisateur['id_role']);
        $this->assertSame('Client', $utilisateur['libelle']);

        $stmt = $db->prepare(
            'SELECT nom, email FROM client WHERE id_utilisateur = (
                SELECT id FROM utilisateur WHERE email = ?
            )'
        );
        $stmt->execute(['estelle@example.com']);
        $profilClient = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($profilClient);
        $this->assertSame('Rojo Estelle', $profilClient['nom']);
        $this->assertSame('estelle@example.com', $profilClient['email']);
    }

    /**
     * @dataProvider roleRedirects
     */
    public function testHomeRedirectsToTheDestinationForEachSeededRole(
        int $roleId,
        string $destination
    ): void {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['redirect'])
            ->getMock();
        $app->expects($this->once())
            ->method('redirect')
            ->with($destination);

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 1);
        $session->set('utilisateur_role', $roleId);

        $controller = new AuthController(
            $app,
            $this->createMock(SimplePdo::class),
            $session
        );
        $controller->home();
    }

    /** @return array<string, array{int, string}> */
    public static function roleRedirects(): array
    {
        return [
            'Visiteur' => [1, '/accueil/visiteur'],
            'Client' => [2, '/utilisateur'],
            'Gestionnaire' => [3, '/gestionnaire'],
            'Administrateur' => [4, '/admin'],
        ];
    }
}
