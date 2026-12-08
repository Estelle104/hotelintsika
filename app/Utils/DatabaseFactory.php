<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use InvalidArgumentException;
use PDO;

/**
 * Builds a SimplePdo connection from Config.
 * Shared helper for bootstrap services and CLI (migrate).
 */
final class DatabaseFactory
{
    /**
     * Whether database is configured (driver non-empty).
     */
    public static function isEnabled(Config $config): bool
    {
        $driver = (string) $config->get('database.driver', '');
        return $driver !== '';
    }

    /**
     * Create a SimplePdo instance from config.
     *
     * @param string|null $baseDir Directory used to resolve a relative SQLite file path
     *                             (pass the project root so web and CLI open the same file)
     *
     * @throws InvalidArgumentException When driver is empty or unsupported
     */
    public static function create(Config $config, ?string $baseDir = null): SimplePdo
    {
        $driver = strtolower((string) $config->get('database.driver', ''));

        if ($driver === '') {
            throw new InvalidArgumentException(
                'Database is not configured. Set database.driver in config.php or DB_DRIVER in .env'
            );
        }

        $dsn = self::buildDsn($config, $driver, $baseDir);
        $user = $config->get('database.user');
        $password = $config->get('database.password');

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $connection = new SimplePdo(
            $dsn,
            $user !== null && $user !== '' ? (string) $user : null,
            $password !== null ? (string) $password : null,
            $options
        );

        if ($driver === 'sqlite') {
            $connection->exec('PRAGMA foreign_keys = ON');
        }

        return $connection;
    }

    private static function buildDsn(Config $config, string $driver, ?string $baseDir = null): string
    {
        if ($driver === 'sqlite') {
            $path = (string) $config->get('database.file_path', '');
            if ($path === '') {
                throw new InvalidArgumentException('database.file_path is required for sqlite');
            }

            $path = self::resolveSqlitePath($path, $baseDir);

            $dir = dirname($path);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }

            return 'sqlite:' . $path;
        }

        if ($driver === 'mysql') {
            $host = (string) $config->get('database.host', 'localhost');
            $dbname = (string) $config->get('database.dbname', '');
            $charset = (string) $config->get('database.charset', 'utf8mb4');

            return 'mysql:host=' . $host . ';dbname=' . $dbname . ';charset=' . $charset;
        }

        throw new InvalidArgumentException('Unsupported database driver: ' . $driver);
    }

    /**
     * Anchor a relative SQLite file path to $baseDir.
     *
     * SQLite resolves relative paths against the process working directory,
     * which differs between the web server (public/) and the CLI (project root).
     */
    private static function resolveSqlitePath(string $path, ?string $baseDir): string
    {
        if ($baseDir === null || $baseDir === '' || $path === ':memory:' || self::isAbsolutePath($path)) {
            return $path;
        }

        return rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . $path;
    }

    private static function isAbsolutePath(string $path): bool
    {
        if ($path === '') {
            return false;
        }

        // Unix absolute path or Windows UNC path
        if ($path[0] === '/' || $path[0] === '\\') {
            return true;
        }

        // Windows drive path (C:\... or C:/...)
        if (preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1) {
            return true;
        }

        // SQLite URI filename (file:...)
        return strncasecmp($path, 'file:', 5) === 0;
    }
}
