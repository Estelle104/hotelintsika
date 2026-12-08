<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use PHPUnit\Framework\TestCase;
use PDOException;

class DatabaseFactoryTest extends TestCase
{
    public function testSqliteConnectionsEnforceForeignKeys(): void
    {
        $db = DatabaseFactory::create(new Config([
            'database' => [
                'driver' => 'sqlite',
                'file_path' => ':memory:',
            ],
        ]));

        $db->exec('CREATE TABLE parent (id INTEGER PRIMARY KEY)');
        $db->exec('CREATE TABLE child (parent_id INTEGER REFERENCES parent(id))');

        $this->expectException(PDOException::class);
        $db->exec('INSERT INTO child (parent_id) VALUES (999)');
    }

    public function testRelativeSqlitePathResolvesAgainstBaseDirectory(): void
    {
        $baseDir = sys_get_temp_dir() . '/flight_skeleton_db_' . uniqid('', true);
        mkdir($baseDir, 0775, true);
        $dbFileName = 'relative_' . uniqid('', true) . '.sqlite';
        $dbFile = $baseDir . DIRECTORY_SEPARATOR . $dbFileName;

        try {
            $db = DatabaseFactory::create(new Config([
                'database' => [
                    'driver' => 'sqlite',
                    'file_path' => $dbFileName,
                ],
            ]), $baseDir);

            $db->exec('CREATE TABLE demo (id INTEGER PRIMARY KEY)');
            unset($db);

            $this->assertFileExists($dbFile, 'SQLite must open the file under the given base directory');
            $this->assertFileDoesNotExist(
                getcwd() . DIRECTORY_SEPARATOR . $dbFileName,
                'SQLite must not create the file in the process working directory'
            );
        } finally {
            if (is_file($dbFile)) {
                unlink($dbFile);
            }
            if (is_dir($baseDir)) {
                rmdir($baseDir);
            }
        }
    }
}
