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

    public function testLoginCreatesProfileForLegacyClientWithoutOne(): void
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
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_utilisateur INTEGER UNIQUE,
                nom TEXT NOT NULL,
                email TEXT,
                supprime_le TEXT
            )'
        );
        $db->prepare(
            'INSERT INTO utilisateur (id, nom, email, mot_de_passe_hash, id_role)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([
            7,
            'Client Historique',
            'ancien-client@example.com',
            password_hash('mot-de-passe-test', PASSWORD_DEFAULT),
            2,
        ]);

        $requestData = new class {
            /** @return array<string, string> */
            public function getData(): array
            {
                return [
                    'email' => 'ancien-client@example.com',
                    'mdp' => 'mot-de-passe-test',
                ];
            }
        };
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect'])
            ->getMock();
        $app->method('request')->willReturn((object) ['data' => $requestData]);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/accueil/client');

        $controller = new AuthController(
            $app,
            $db,
            new Session(['start_session' => false])
        );
        $controller->login();

        $stmt = $db->prepare(
            'SELECT nom, email FROM client WHERE id_utilisateur = ?'
        );
        $stmt->execute([7]);
        $profil = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertIsArray($profil);
        $this->assertSame('Client Historique', $profil['nom']);
        $this->assertSame('ancien-client@example.com', $profil['email']);
    }

    public function testReinitialiserAccepteUnJetonValideUneSeuleFois(): void
    {
        $db = $this->createResetDatabase();
        $hashAvant = $this->motDePasseHash($db);

        $app = $this->createResetApp([
            'jeton' => 'jeton-valide-test',
            'mdp' => 'nouveau-mot-de-passe',
            'confirmation' => 'nouveau-mot-de-passe',
        ]);
        $app->expects($this->once())->method('redirect')->with('/login');

        (new AuthController($app, $db, new Session(['start_session' => false])))->reinitialiser();

        $this->assertNotSame($hashAvant, $this->motDePasseHash($db));
        $this->assertTrue(password_verify('nouveau-mot-de-passe', $this->motDePasseHash($db)));

        $stmt = $db->prepare('SELECT COUNT(*) FROM jeton_compte WHERE utilise_le IS NOT NULL');
        $stmt->execute();
        $this->assertSame(1, (int) $stmt->fetchColumn());

        // Deuxième emploi du même jeton : refusé.
        $app2 = $this->createResetApp([
            'jeton' => 'jeton-valide-test',
            'mdp' => 'autre-mot-de-passe',
            'confirmation' => 'autre-mot-de-passe',
        ]);
        $app2->expects($this->once())
            ->method('render')
            ->with(
                'auth/reinitialiser',
                $this->callback(static function (array $data): bool {
                    return $data['jetonValide'] === false
                        && str_contains((string) $data['erreur'], 'invalide ou a expiré');
                })
            );

        (new AuthController($app2, $db, new Session(['start_session' => false])))->reinitialiser();
        $this->assertTrue(password_verify('nouveau-mot-de-passe', $this->motDePasseHash($db)));
    }

    public function testReinitialiserRefuseUnJetonExpire(): void
    {
        $db = $this->createResetDatabase(expireDansHeures: -1);

        $app = $this->createResetApp([
            'jeton' => 'jeton-valide-test',
            'mdp' => 'nouveau-mot-de-passe',
            'confirmation' => 'nouveau-mot-de-passe',
        ]);
        $app->expects($this->once())
            ->method('render')
            ->with(
                'auth/reinitialiser',
                $this->callback(static function (array $data): bool {
                    return $data['jetonValide'] === false;
                })
            );

        (new AuthController($app, $db, new Session(['start_session' => false])))->reinitialiser();
    }

    public function testDemandeReinitialisationMemeMessagePourAdresseInconnue(): void
    {
        $db = $this->createResetDatabase(0);
        $messages = [];

        foreach (['client@example.com', 'inconnu@example.com'] as $email) {
            $capture = null;
            $app = $this->createResetApp(['email' => $email]);
            $app->method('render')->willReturnCallback(
                static function (string $vue, array $data) use (&$capture): void {
                    $capture = $data['message'] ?? null;
                }
            );

            (new AuthController($app, $db, new Session(['start_session' => false])))->demanderMotDePasseOublie();
            $messages[] = $capture;
        }

        $this->assertNotNull($messages[0]);
        $this->assertSame($messages[0], $messages[1]);

        // Un seul jeton créé (pour l'adresse connue uniquement).
        $stmt = $db->prepare('SELECT COUNT(*) FROM jeton_compte');
        $stmt->execute();
        $this->assertSame(1, (int) $stmt->fetchColumn());
    }

    public function testDemandeReinitialisationLimiteeATroisParHeure(): void
    {
        $db = $this->createResetDatabase(0);

        foreach (['client@example.com', 'client@example.com', 'client@example.com', 'client@example.com'] as $email) {
            $app = $this->createResetApp(['email' => $email]);
            (new AuthController($app, $db, new Session(['start_session' => false])))->demanderMotDePasseOublie();
        }

        $stmt = $db->prepare('SELECT COUNT(*) FROM jeton_compte');
        $stmt->execute();
        $this->assertSame(3, (int) $stmt->fetchColumn());

        // Le jeton n'est jamais stocké en clair : seule son empreinte SHA-256 (64 hex) est conservée.
        $stmt = $db->prepare('SELECT jeton_hash FROM jeton_compte LIMIT 1');
        $stmt->execute();
        $empreinte = (string) $stmt->fetchColumn();
        $this->assertSame(64, strlen($empreinte));
        $this->assertTrue(ctype_xdigit($empreinte));
    }

    private function createResetDatabase(int $expireDansHeures = 1): SimplePdo
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec(
            'CREATE TABLE utilisateur (
                id INTEGER PRIMARY KEY,
                nom TEXT NOT NULL,
                email TEXT NOT NULL,
                mot_de_passe_hash TEXT NOT NULL,
                id_role INTEGER NOT NULL DEFAULT 2,
                actif INTEGER NOT NULL DEFAULT 1
            )'
        );
        $db->exec(
            'CREATE TABLE jeton_compte (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_utilisateur INTEGER NOT NULL,
                type TEXT NOT NULL,
                jeton_hash TEXT NOT NULL,
                expire_le TEXT NOT NULL,
                utilise_le TEXT,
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
        $stmt = $db->prepare(
            'INSERT INTO utilisateur (id, nom, email, mot_de_passe_hash) VALUES (5, \'Client Test\', \'client@example.com\', ?)'
        );
        $stmt->execute([password_hash('ancien-mot-de-passe', PASSWORD_DEFAULT)]);

        if ($expireDansHeures !== 0) {
            $expire = gmdate('Y-m-d H:i:s', time() + $expireDansHeures * 3600);
            $stmt = $db->prepare(
                'INSERT INTO jeton_compte (id_utilisateur, type, jeton_hash, expire_le)
                 VALUES (5, \'reinitialisation_mdp\', ?, ?)'
            );
            $stmt->execute([hash('sha256', 'jeton-valide-test'), $expire]);
        }

        return $db;
    }

    /**
     * @param array<string,mixed> $data
     * @return Engine&\PHPUnit\Framework\MockObject\MockObject
     */
    private function createResetApp(array $data): Engine
    {
        $requestData = new class ($data) {
            /** @var array<string, mixed> */
            private array $data;

            /** @param array<string,mixed> $data */
            public function __construct(array $data)
            {
                $this->data = $data;
            }

            /** @return array<string,mixed> */
            public function getData(): array
            {
                return $this->data;
            }
        };
        $request = (object) [
            'data' => $requestData,
            'query' => (object) [],
        ];

        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'render'])
            ->getMock();
        $app->method('request')->willReturn($request);

        return $app;
    }

    private function motDePasseHash(SimplePdo $db): string
    {
        $stmt = $db->prepare('SELECT mot_de_passe_hash FROM utilisateur WHERE id = 5');
        $stmt->execute();

        return (string) $stmt->fetchColumn();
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

    public function testLogoutClearsSessionAfterValidCsrfToken(): void
    {
        $request = (object) ['data' => (object) ['csrf_token' => 'valid-token']];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->once())
            ->method('redirect')
            ->with('/login');
        $app->expects($this->never())->method('halt');

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('utilisateur_role', 3);
        $session->set('auth_csrf_token', 'valid-token');

        (new AuthController($app, $this->createMock(SimplePdo::class), $session))->logout();

        $this->assertNull($session->get('utilisateur_id'));
        $this->assertNull($session->get('utilisateur_role'));
    }

    public function testLogoutRejectsInvalidCsrfToken(): void
    {
        $request = (object) ['data' => (object) ['csrf_token' => 'invalid-token']];
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->addMethods(['request', 'redirect', 'halt'])
            ->getMock();
        $app->method('request')->willReturn($request);
        $app->expects($this->never())->method('redirect');
        $app->expects($this->once())
            ->method('halt')
            ->with(403, 'Jeton CSRF invalide.');

        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', 10);
        $session->set('auth_csrf_token', 'valid-token');

        (new AuthController($app, $this->createMock(SimplePdo::class), $session))->logout();

        $this->assertSame(10, $session->get('utilisateur_id'));
    }

    /** @return array<string, array{int, string}> */
    public static function roleRedirects(): array
    {
        return [
            'Visiteur' => [1, '/accueil/visiteur'],
            'Client' => [2, '/accueil/client'],
            'Gestionnaire' => [3, '/accueil/gestionnaire'],
            'Administrateur' => [4, '/accueil/administrateur'],
        ];
    }
}
