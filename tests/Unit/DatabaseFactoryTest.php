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
}
