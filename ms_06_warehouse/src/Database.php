<?php
declare(strict_types=1);

namespace Warehouse;

use PDO;
use PDOException;

final class Database
{
    public static function path(): string
    {
        $path = getenv('DB_PATH') ?: 'database/warehouse.sqlite';

        return str_starts_with($path, '/') || $path === ':memory:' ? $path : dirname(__DIR__) . '/' . $path;
    }

    public static function connection(): PDO
    {
        static $connection;
        if ($connection instanceof PDO) {
            return $connection;
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        // SQLite has no SELECT ... FOR UPDATE: take the write lock when a
        // transaction starts so read-then-write sequences stay serialized.
        if (defined('Pdo\\Sqlite::ATTR_TRANSACTION_MODE')) {
            $options[constant('Pdo\\Sqlite::ATTR_TRANSACTION_MODE')] = constant('Pdo\\Sqlite::TRANSACTION_MODE_IMMEDIATE');
        }

        try {
            $connection = new PDO('sqlite:' . self::path(), null, null, $options);
            $connection->exec('PRAGMA busy_timeout = 5000');
            $connection->exec('PRAGMA foreign_keys = ON');
        } catch (PDOException $exception) {
            throw new \RuntimeException('Unable to open the warehouse database', 0, $exception);
        }

        return $connection;
    }
}
