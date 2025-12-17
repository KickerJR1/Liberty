<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for helpers.
 */
if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        /** @var string|false|null $value */
        $value = $_ENV[$key] ?? ($_SERVER[$key] ?? getenv($key));
        if ($value === false || $value === null) {
            return $default;
        }

        $normalized = strtolower($value);
        return match ($normalized) {
            'true', '(true)' => true,
            'false', '(false)' => false,
            'null', '(null)' => null,
            default => $value,
        };
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        $root = dirname(__DIR__, 2);
        return rtrim($root, DIRECTORY_SEPARATOR)
            . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : '');
    }
}

if (!function_exists('config_path')) {
    function config_path(string $path = ''): string
    {
        return base_path('config' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('view_path')) {
    function view_path(string $path = ''): string
    {
        return base_path('app' . DIRECTORY_SEPARATOR . 'Views' . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : ''));
    }
}

if (!function_exists('config')) {
    function config(string $key, $default = null)
    {
        return \App\Core\Config::get($key, $default);
    }
}

if (!function_exists('config_env')) {
    function config_env(string $section, $default = [])
    {
        $core = \App\Core\Config::get('core', []);
        $env = $core['environment'] ?? 'development';
        return $core[$section][$env] ?? $default;
    }
}
