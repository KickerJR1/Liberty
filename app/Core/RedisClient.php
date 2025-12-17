<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for RedisClient.
 */
namespace App\Core;

use Predis\Client;

class RedisClient
{
    private static ?Client $client = null;

    public static function connection(): ?Client
    {
        if (self::$client instanceof Client) {
            return self::$client;
        }

        if (!class_exists(Client::class)) {
            return null;
        }

        $config = Config::get('redis', []);
        if (!$config) {
            return null;
        }

        $parameters = [
            'scheme' => 'tcp',
            'host' => $config['host'] ?? '127.0.0.1',
            'port' => $config['port'] ?? 6379,
            'database' => $config['database'] ?? 0,
            'timeout' => $config['timeout'] ?? 1.0,
        ];

        if (!empty($config['password'])) {
            $parameters['password'] = $config['password'];
        }

        try {
            self::$client = new Client($parameters);
        } catch (\Throwable $e) {
            self::$client = null;
        }

        return self::$client;
    }
}

