<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Controller\AuthController;
use App\Controller\CategorieController;
use App\Controller\ClientController;
use App\Controller\CommandeController;
use App\Controller\PaiementController;
use App\Controller\PanierController;
use App\Controller\PlatController;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FormulairesSuppressionTest extends TestCase
{
    public function testInscriptionErreursParChampEtSaisieConservee(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $db->exec('CREATE TABLE utilisateur (id INTEGER PRIMARY KEY, nom TEXT, email TEXT, mot_de_passe_hash TEXT, id_role INTEGER, actif INTEGER)');

        $app = $this->createApp([
            'nom' => '',
            'prenom' => 'Aina',
            'email' => 'pas-un-email',
            'mdp' => 'court',
        ]);

        $capture = null;
        $app->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function (string $vue, array $data) use (&$capture): void {
                $capture = [$vue, $data];
            });
        $app->expects($this->never())->method('redirect');

        (new AuthController($app, $db, new Session(['start_session' => false])))->inscription();

        self::assertIsArray($capture);
        self::assertSame('auth/inscription', $capture[0]);
        self::assertSame('Aina', $capture[1]['prenom']);
        self::assertSame('pas-un-email', $capture[1]['email']);
        self::assertArrayNotHasKey('mdp', $capture[1]);
        self::assertArrayHasKey('nom', $capture[1]['erreurs']);
        self::assertArrayHasKey('email', $capture[1]['erreurs']);
        self::assertArrayHasKey('mdp', $capture[1]['erreurs']);
        self::assertArrayNotHasKey('prenom', $capture[1]['erreurs']);
        self::assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM utilisateur'));
    }

    public function testConnexionErreurPresDuChampEmailEtSaisieConservee(): void
    {
        $app = $this->createApp(['email' => 'abc', 'mdp' => 'secret']);

        $capture = null;
        $app->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function (string $vue, array $data) use (&$capture): void {
                $capture = [$vue, $data];
            });

        (new AuthController(
            $app,
            new SimplePdo('sqlite::memory:'),
            new Session(['start_session' => false])
        ))->login();

        self::assertIsArray($capture);
        self::assertSame('abc', $capture[1]['email']);
        self::assertArrayHasKey('email', $capture[1]['erreurs']);
        self::assertArrayNotHasKey('mdp', $capture[1]['erreurs']);
        self::assertArrayNotHasKey('mdp', $capture[1]);
    }

    public function testPlatErreursParChampEtSaisieConservee(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO categorie (libelle) VALUES ('Plats')");

        $app = $this->createApp([
            'nom' => '',
            'prix' => '-5',
            'id_categorie' => '',
            'descriptions' => str_repeat('a', 256),
            'disponible' => '7',
            'csrf_token' => 'valid-token',
        ]);

        $capture = null;
        $app->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function (string $vue, array $data) use (&$capture): void {
                $capture = [$vue, $data];
            });

        (new PlatController($app, $db, $this->createSession(3, 'catalogue_csrf_token')))->pageStore();

        self::assertIsArray($capture);
        self::assertSame('gestionnaire/plats/form', $capture[0]);

        foreach (['nom', 'prix', 'id_categorie', 'descriptions', 'disponible'] as $champ) {
            self::assertArrayHasKey($champ, $capture[1]['erreurs']);
        }

        self::assertSame('-5', (string) $capture[1]['plat']['prix']);
        self::assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM plat'));

        // Tout est valide sauf la categorie, qui n'existe pas en base.
        $app2 = $this->createApp([
            'nom' => 'Romazava',
            'prix' => '8000',
            'id_categorie' => '999',
            'descriptions' => 'Bouillon',
            'disponible' => '1',
            'csrf_token' => 'valid-token',
        ]);

        $capture2 = null;
        $app2->expects($this->once())
            ->method('render')
            ->willReturnCallback(static function (string $vue, array $data) use (&$capture2): void {
                $capture2 = $data;
            });

        (new PlatController($app2, $db, $this->createSession(3, 'catalogue_csrf_token')))->pageStore();

        self::assertIsArray($capture2);
        self::assertArrayHasKey('id_categorie', $capture2['erreurs']);
        self::assertArrayNotHasKey('nom', $capture2['erreurs']);
    }

    public function testCategorieSuppressionLogiquePuisDefinitiveReserveeAdmin(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO categorie (libelle) VALUES ('Boissons')");
        $id = (int) $db->lastInsertId();

        $deleteApp = $this->createApp(['csrf_token' => 'valid-token']);
        $deleteApp->expects($this->once())->method('redirect')
            ->with('/gestionnaire/categories?status=deleted');
        (new CategorieController($deleteApp, $db, $this->createSession(3, 'catalogue_csrf_token')))
            ->pageDelete((string) $id);

        self::assertNotFalse($this->fetchColumn($db, 'SELECT supprime_le FROM categorie WHERE id = ' . $id));

        $forbiddenApp = $this->createApp(['csrf_token' => 'valid-token']);
        $forbiddenApp->expects($this->once())->method('redirect')
            ->with('/gestionnaire/categories?status=forbidden');
        (new CategorieController($forbiddenApp, $db, $this->createSession(3, 'catalogue_csrf_token')))
            ->pageDeleteDefinitive((string) $id);
        self::assertSame(1, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM categorie WHERE id = ' . $id));

        $adminApp = $this->createApp(['csrf_token' => 'valid-token']);
        $adminApp->expects($this->once())->method('redirect')
            ->with('/gestionnaire/categories?status=deleted_definitif');
        (new CategorieController($adminApp, $db, $this->createSession(4, 'catalogue_csrf_token')))
            ->pageDeleteDefinitive((string) $id);
        self::assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM categorie WHERE id = ' . $id));
    }

    public function testPlatSuppressionDefinitiveBloqueeParUneLigneDeCommande(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO categorie (libelle) VALUES ('Plats')");
        $categorieId = (int) $db->lastInsertId();
        $db->prepare('INSERT INTO plat (nom, prix, id_categorie) VALUES (?, ?, ?)')
            ->execute(['Romazava', 8000, $categorieId]);
        $platId = (int) $db->lastInsertId();
        $db->exec("INSERT INTO client (id, nom) VALUES (1, 'Rakoto')");
        $db->exec("INSERT INTO commande (id, id_client, montant_total) VALUES (1, 1, 8000)");
        $db->prepare('INSERT INTO commande_ligne (id_commande, id_plat, quantite, prix_unitaire) VALUES (?, ?, ?, ?)')
            ->execute([1, $platId, 1, 8000]);

        $app = $this->createApp(['csrf_token' => 'valid-token']);
        $app->expects($this->once())->method('redirect')
            ->with('/gestionnaire/plats?status=used');
        (new PlatController($app, $db, $this->createSession(4, 'catalogue_csrf_token')))
            ->pageDeleteDefinitive((string) $platId);

        self::assertSame(1, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM plat WHERE id = ' . $platId));
    }

    public function testClientBloqueParCommandeActivePuisSuppressionLogique(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO client (id, nom) VALUES (1, 'Rakoto')");
        $db->exec("INSERT INTO commande (id, id_client, montant_total) VALUES (1, 1, 8000)");
        $db->exec("INSERT INTO categorie (id, libelle) VALUES (1, 'Plats')");
        $db->exec("INSERT INTO plat (id, nom, prix, id_categorie) VALUES (9, 'Plat test', 1000, 1)");
        $db->exec("INSERT INTO panier_ligne (id_client, id_plat, quantite) VALUES (1, 9, 2)");

        $bloque = $this->createApp();
        $bloque->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false && strpos($p['message'], 'commandes') !== false;
            }), 409);
        $this->avecEnTeteCsrf('valid-token', static function () use ($bloque, $db): void {
            (new ClientController($bloque, $db, self::sessionPour(3, 10, 'catalogue_csrf_token')))->delete(1);
        });
        self::assertNull($this->fetchColumn($db, 'SELECT supprime_le FROM client WHERE id = 1'));

        $db->exec("UPDATE commande SET supprime_le = CURRENT_TIMESTAMP WHERE id = 1");

        $ok = $this->createApp();
        $ok->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === true;
            }));
        $this->avecEnTeteCsrf('valid-token', static function () use ($ok, $db): void {
            (new ClientController($ok, $db, self::sessionPour(3, 10, 'catalogue_csrf_token')))->delete(1);
        });

        self::assertNotFalse($this->fetchColumn($db, 'SELECT supprime_le FROM client WHERE id = 1'));
        self::assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM panier_ligne WHERE id_client = 1'));
    }

    public function testClientDefinitiveAdminSeulementEtBloqueeParCommande(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO client (id, nom) VALUES (1, 'Rakoto')");
        $db->exec("INSERT INTO commande (id, id_client, montant_total) VALUES (1, 1, 8000)");

        $gestionnaire = $this->createApp();
        $gestionnaire->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false;
            }), 403);
        $this->avecEnTeteCsrf('valid-token', static function () use ($gestionnaire, $db): void {
            (new ClientController($gestionnaire, $db, self::sessionPour(3, 20, 'catalogue_csrf_token')))->deleteDefinitive(1);
        });
        self::assertSame(1, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM client WHERE id = 1'));

        $admin = $this->createApp();
        $admin->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false && strpos($p['message'], 'commandes') !== false;
            }), 409);
        $this->avecEnTeteCsrf('valid-token', static function () use ($admin, $db): void {
            (new ClientController($admin, $db, self::sessionPour(4, 21, 'catalogue_csrf_token')))->deleteDefinitive(1);
        });
        self::assertSame(1, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM client WHERE id = 1'));
    }

    public function testCommandeSuppressionLogiqueDefinitiveEtBlocagePaiement(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO client (id, id_utilisateur, nom) VALUES (1, 10, 'Rakoto'), (2, 11, 'Nirina')");
        $db->exec("INSERT INTO statut (id, libelle) VALUES (1, 'EN_ATTENTE')");
        $db->exec("INSERT INTO commande (id, id_client, id_statut, montant_total) VALUES (1, 1, 1, 8000), (2, 1, 1, 5000), (3, 1, 1, 1000)");
        $db->exec("INSERT INTO categorie (id, libelle) VALUES (1, 'Plats')");
        $db->exec("INSERT INTO plat (id, nom, prix, id_categorie) VALUES (9, 'Plat test', 8000, 1)");
        $db->exec("INSERT INTO commande_ligne (id_commande, id_plat, quantite, prix_unitaire) VALUES (1, 9, 1, 8000)");
        $db->exec("INSERT INTO histo_commande (id_commande, id_statut) VALUES (1, 1)");
        $db->exec("INSERT INTO paiement (id_commande, montant) VALUES (2, 5000)");

        // Un autre client ne peut pas supprimer la commande.
        $autre = $this->createApp();
        $autre->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false;
            }), 403);
        $this->avecEnTeteCsrf('valid-token', static function () use ($autre, $db): void {
            (new CommandeController($autre, $db, self::sessionPour(2, 11, 'commande_csrf_token')))->supprimer('3');
        });

        // Le proprietaire supprime logiquement : lignes et historique restent.
        $proprio = $this->createApp();
        $proprio->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === true;
            }));
        $this->avecEnTeteCsrf('valid-token', static function () use ($proprio, $db): void {
            (new CommandeController($proprio, $db, self::sessionPour(2, 10, 'commande_csrf_token')))->supprimer('1');
        });
        self::assertNotFalse($this->fetchColumn($db, 'SELECT supprime_le FROM commande WHERE id = 1'));
        self::assertSame(1, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM histo_commande WHERE id_commande = 1'));

        // Definitive reservee a l'administrateur, puis cascades manuelles.
        $nonAdmin = $this->createApp();
        $nonAdmin->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false;
            }), 403);
        $this->avecEnTeteCsrf('valid-token', static function () use ($nonAdmin, $db): void {
            (new CommandeController($nonAdmin, $db, self::sessionPour(3, 12, 'commande_csrf_token')))->supprimerDefinitivement('1');
        });

        $admin = $this->createApp();
        $admin->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === true;
            }));
        $this->avecEnTeteCsrf('valid-token', static function () use ($admin, $db): void {
            (new CommandeController($admin, $db, self::sessionPour(4, 13, 'commande_csrf_token')))->supprimerDefinitivement('1');
        });
        self::assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM commande WHERE id = 1'));
        self::assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM commande_ligne WHERE id_commande = 1'));
        self::assertSame(0, (int) $this->fetchColumn($db, 'SELECT COUNT(*) FROM histo_commande WHERE id_commande = 1'));

        // Paiement enregistre : suppression et definitive bloquees.
        $bloque = $this->createApp();
        $bloque->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false && strpos($p['message'], 'paiement') !== false;
            }), 409);
        $this->avecEnTeteCsrf('valid-token', static function () use ($bloque, $db): void {
            (new CommandeController($bloque, $db, self::sessionPour(3, 12, 'commande_csrf_token')))->supprimer('2');
        });
        self::assertNull($this->fetchColumn($db, 'SELECT supprime_le FROM commande WHERE id = 2'));
    }

    public function testCommandeCreerErreursModeEtAdresse(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO client (id, id_utilisateur, nom) VALUES (1, 10, 'Rakoto')");

        $app = $this->createApp(['mode_livraison' => 'LIVRAISON', 'adresse_livraison' => '']);
        $app->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false
                    && isset($p['erreurs']['adresse_livraison'])
                    && !isset($p['erreurs']['mode_livraison']);
            }), 400);
        $this->avecEnTeteCsrf('valid-token', static function () use ($app, $db): void {
            (new CommandeController($app, $db, self::sessionPour(2, 10, 'commande_csrf_token')))->creer();
        });

        $app2 = $this->createApp(['mode_livraison' => 'TELEPORT', 'adresse_livraison' => '']);
        $app2->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return isset($p['erreurs']['mode_livraison']);
            }), 400);
        $this->avecEnTeteCsrf('valid-token', static function () use ($app2, $db): void {
            (new CommandeController($app2, $db, self::sessionPour(2, 10, 'commande_csrf_token')))->creer();
        });
    }

    public function testPanierQuantiteInvalideErreurDeChamp(): void
    {
        $db = $this->createDatabase();
        $db->exec("INSERT INTO client (id, id_utilisateur, nom) VALUES (1, 10, 'Rakoto')");
        $db->exec("INSERT INTO categorie (id, libelle) VALUES (1, 'Plats')");
        $db->exec("INSERT INTO plat (id, nom, prix, id_categorie, disponible) VALUES (9, 'Plat test', 1000, 1, 1)");
        $db->exec("INSERT INTO panier_ligne (id_client, id_plat, quantite) VALUES (1, 9, 1)");

        $app = $this->createApp(['quantite' => '0']);
        $app->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false && isset($p['erreurs']['quantite']);
            }), 400);
        $this->avecEnTeteCsrf('valid-token', static function () use ($app, $db): void {
            (new PanierController($app, $db, self::sessionPour(2, 10, 'commande_csrf_token')))->modifier('9');
        });
    }

    public function testPaiementMontantInvalideErreurDeChamp(): void
    {
        $app = $this->createApp(['id_commande' => '1', 'montant' => '0']);
        $app->expects($this->once())->method('json')
            ->with($this->callback(static function (array $p): bool {
                return $p['success'] === false && isset($p['erreurs']['montant']);
            }), 400);
        $session = self::sessionPour(2, 10, 'commande_csrf_token');
        $session->set('utilisateur_nom', 'Rakoto');
        $db = $this->createDatabase();
        $this->avecEnTeteCsrf('valid-token', static function () use ($app, $db, $session): void {
            (new PaiementController($app, $db, $session))->store();
        });
    }

    public function testMigrationDeletedAtRefleteSupprimeLe(): void
    {
        $db = new SimplePdo('sqlite::memory:');
        $schema = file_get_contents(__DIR__ . '/../../migrations/20261208102440_create_restaurant_schema.sql');
        $migration = file_get_contents(__DIR__ . '/../../migrations/20261211120000_add_deleted_at_soft_delete.sql');
        self::assertIsString($schema);
        self::assertIsString($migration);
        $db->exec($schema);
        $db->exec($migration);

        $db->exec("INSERT INTO client (nom) VALUES ('Aya')");
        $db->exec('UPDATE client SET supprime_le = CURRENT_TIMESTAMP');
        $stmtClient = $db->prepare('SELECT supprime_le, deleted_at FROM client');
        $stmtClient->execute();
        $ligne = $stmtClient->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($ligne);
        self::assertNotNull($ligne['supprime_le']);
        self::assertSame($ligne['supprime_le'], $ligne['deleted_at']);

        $db->exec("INSERT INTO categorie (libelle) VALUES ('Plats')");
        $stmtCategorie = $db->prepare('SELECT supprime_le, deleted_at FROM categorie');
        $stmtCategorie->execute();
        $categorie = $stmtCategorie->fetch(PDO::FETCH_ASSOC);
        self::assertIsArray($categorie);
        self::assertNull($categorie['supprime_le']);
        self::assertNull($categorie['deleted_at']);
    }

    /**
     * @param array<string,string> $data
     * @return Engine&MockObject
     */
    private function createApp(array $data = []): Engine
    {
        $app = $this->getMockBuilder(Engine::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['get'])
            ->addMethods(['request', 'render', 'redirect', 'json', 'halt'])
            ->getMock();
        $app->method('get')->willReturn('/');

        // Flight expose les donnees a la fois en proprietes et via getData().
        $donnees = new class extends \stdClass {
            /** @return array<string,string> */
            public function getData(): array
            {
                return (array) $this;
            }
        };

        foreach ($data as $cle => $valeur) {
            $donnees->$cle = $valeur;
        }

        $app->method('request')->willReturn((object) [
            'data' => $donnees,
            'query' => (object) [],
        ]);

        return $app;
    }

    private static function sessionPour(int $role, int $utilisateurId, ?string $cleJeton): Session
    {
        $session = new Session(['start_session' => false]);
        $session->set('utilisateur_id', $utilisateurId);
        $session->set('utilisateur_role', $role);

        if ($cleJeton !== null) {
            $session->set($cleJeton, 'valid-token');
        }

        return $session;
    }

    private function createSession(int $role, ?string $cleJeton): Session
    {
        return self::sessionPour($role, 10, $cleJeton);
    }

    private function avecEnTeteCsrf(string $jeton, \Closure $action): void
    {
        $precedent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        $_SERVER['HTTP_X_CSRF_TOKEN'] = $jeton;

        try {
            $action();
        } finally {
            if ($precedent === null) {
                unset($_SERVER['HTTP_X_CSRF_TOKEN']);
            } else {
                $_SERVER['HTTP_X_CSRF_TOKEN'] = $precedent;
            }
        }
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
        $db->exec(
            'CREATE TABLE client (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_utilisateur INTEGER,
                nom VARCHAR(100) NOT NULL,
                telephone VARCHAR(30) UNIQUE,
                email VARCHAR(150),
                adresse VARCHAR(255),
                cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                supprime_le TEXT
            )'
        );
        $db->exec('CREATE TABLE panier (id_client INTEGER PRIMARY KEY REFERENCES client(id) ON DELETE CASCADE, cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP)');
        $db->exec(
            'CREATE TABLE panier_ligne (
                id_client INTEGER NOT NULL,
                id_plat INTEGER NOT NULL REFERENCES plat(id),
                quantite INTEGER NOT NULL CHECK (quantite > 0),
                PRIMARY KEY (id_client, id_plat)
            )'
        );
        $db->exec('CREATE TABLE statut (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle VARCHAR(50))');
        $db->exec('CREATE TABLE mode_livraison (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle VARCHAR(50))');
        $db->exec(
            'CREATE TABLE commande (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_client INTEGER NOT NULL REFERENCES client(id),
                cree_par INTEGER,
                date_commande TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                mode_livraison INTEGER REFERENCES mode_livraison(id),
                adresse_livraison VARCHAR(255),
                id_statut INTEGER REFERENCES statut(id),
                supprime_le TEXT,
                montant_total BIGINT NOT NULL CHECK (montant_total > 0)
            )'
        );
        $db->exec(
            'CREATE TABLE commande_ligne (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_commande INTEGER NOT NULL REFERENCES commande(id) ON DELETE CASCADE,
                id_plat INTEGER NOT NULL REFERENCES plat(id),
                quantite INTEGER NOT NULL CHECK (quantite > 0),
                prix_unitaire INTEGER NOT NULL CHECK (prix_unitaire > 0),
                UNIQUE (id_commande, id_plat)
            )'
        );
        $db->exec('CREATE TABLE histo_commande (id INTEGER PRIMARY KEY AUTOINCREMENT, id_commande INTEGER REFERENCES commande(id), daty TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, id_statut INTEGER REFERENCES statut(id))');
        $db->exec(
            'CREATE TABLE paiement (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                id_commande INTEGER NOT NULL REFERENCES commande(id),
                cree_le TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                id_statut INTEGER REFERENCES statut(id),
                montant BIGINT NOT NULL CHECK (montant > 0),
                paye_par VARCHAR(255)
            )'
        );
        $db->exec('CREATE TABLE caisse (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle VARCHAR(50) NOT NULL UNIQUE, montant BIGINT NOT NULL CHECK (montant > 0))');
        $db->exec('CREATE TABLE type_mvt_argent (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle VARCHAR(50))');
        $db->exec('CREATE TABLE mvt_caisse (id INTEGER PRIMARY KEY AUTOINCREMENT, libelle VARCHAR(50) NOT NULL, montant BIGINT NOT NULL CHECK (montant > 0), id_caisse INTEGER REFERENCES caisse(id), id_type_mvt_argent INTEGER REFERENCES type_mvt_argent(id))');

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
}
