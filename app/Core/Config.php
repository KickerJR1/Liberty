<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for Config.
 */
namespace App\Core;

use RuntimeException;

class Config
{
    private static array $items = [];
    private static bool $loaded = false;

    public static function get(string $key, $default = null)
    {
        if (!self::$loaded) {
            self::load();
        }

        $segments = explode('.', $key);
        $value = self::$items;

        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }

        return $value;
    }

    private static function load(): void
    {
        $configDir = config_path();
        if (!is_dir($configDir)) {
            throw new RuntimeException('Config directory not found: ' . $configDir);
        }

        foreach (glob($configDir . DIRECTORY_SEPARATOR . '*.php') as $file) {
            $key = basename($file, '.php');
            self::$items[$key] = require $file;
        }

        self::$loaded = true;
    }
}
