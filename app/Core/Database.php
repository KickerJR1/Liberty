<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for Database.
 */
namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        $connections = Config::get('database', []);
        if (!$connections) {
            throw new RuntimeException('Database configuration is missing.');
        }

        // New config returns a single environment block; older format returns an array keyed by env.
        $env = Config::get('app.env', 'production');
        if (isset($connections['driver'])) {
            $config = $connections;
        } elseif (isset($connections[$env])) {
            $config = $connections[$env];
        } elseif (isset($connections['production'])) {
            $config = $connections['production'];
        } else {
            $config = reset($connections);
        }

        if (!$config) {
            throw new RuntimeException('Unable to resolve database configuration for environment: ' . $env);
        }

        $dsn = sprintf(
            '%s:host=%s;port=%s;dbname=%s;charset=%s',
            $config['driver'] ?? 'mysql',
            $config['host'] ?? 'localhost',
            $config['port'] ?? 3306,
            $config['database'] ?? '',
            $config['charset'] ?? 'utf8mb4'
        );

        try {
            self::$connection = new PDO(
                $dsn,
                $config['username'] ?? 'root',
                $config['password'] ?? '',
                $config['options'] ?? []
            );
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
        }

        return self::$connection;
    }
}
