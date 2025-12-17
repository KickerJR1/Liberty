<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  Config
 * @brief    Configuration for core.
 */
// Resolve the active environment. Prefer APP_ENV, otherwise infer from host (production/test), fallback to development.
$environment = env('APP_ENV');
if (!$environment) {
    $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
    if (stripos($host, 'washedintheblood.org') !== false) {
        $environment = 'production';
    } elseif (stripos($host, 'lbc.kickersweb.com') !== false) {
        $environment = 'test';
    } else {
        $environment = 'development';
    }
}

return [
    'environment' => $environment,

    'app' => [
        'development' => [
            'name' => env('APP_NAME', 'My PHP Site'),
            'debug' => (bool)env('APP_DEBUG', true),
            'url' => env('APP_URL', 'http://site3.local'),
            'prayer_request_email' => env('PRAYER_REQUEST_EMAIL', ''),
        ],
        'test' => [
            'name' => env('APP_NAME', 'Test Site'),
            'debug' => (bool)env('APP_DEBUG', true),
            'url' => env('APP_URL', 'http://lbc.kickersweb.com'),
            'prayer_request_email' => env('PRAYER_REQUEST_EMAIL', ''),
        ],
        'production' => [
            'name' => env('APP_NAME', 'My PHP Site'),
            'debug' => (bool)env('APP_DEBUG', false),
            'url' => env('APP_URL', 'https://washedintheblood.org'),
            'prayer_request_email' => env('PRAYER_REQUEST_EMAIL', ''),
        ],
    ],

    'database' => [
        'development' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'lbc',
            'username' => 'root',
            'password' => '',
            'charset' => 'utf8mb4',
            'options' => [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ],
        ],
        'test' => [
            'driver' => 'mysql',
            'host' => 'localhost',
            'port' => 3306,
            'database' => 'kickersw_lbc',
            'username' => 'kickersw_db',
            'password' => '!LibertyBaptist55',
            'charset' => 'utf8mb4',
            'options' => [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ],
        ],
        'production' => [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'lbc',
            'username' => 'root',
            'password' => '',
            'charset' => 'utf8mb4',
            'options' => [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ],
        ],
    ],

    'redis' => [
        'development' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => (int)env('REDIS_PORT', 6379),
            'password' => env('REDIS_PASSWORD', null),
            'database' => (int)env('REDIS_DB', 0),
            'timeout' => (float)env('REDIS_TIMEOUT', 1.0),
        ],
        'test' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => (int)env('REDIS_PORT', 6379),
            'password' => env('REDIS_PASSWORD', null),
            'database' => (int)env('REDIS_DB', 1),
            'timeout' => (float)env('REDIS_TIMEOUT', 1.0),
        ],
        'production' => [
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'port' => (int)env('REDIS_PORT', 6379),
            'password' => env('REDIS_PASSWORD', null),
            'database' => (int)env('REDIS_DB', 0),
            'timeout' => (float)env('REDIS_TIMEOUT', 1.0),
        ],
    ],

    'mail' => [
        'development' => [
            'host' => env('MAIL_HOST', ''),
            'port' => (int)env('MAIL_PORT', 587),
            'encryption' => env('MAIL_ENCRYPTION', ''),
            'username' => env('MAIL_USERNAME', ''),
            'password' => env('MAIL_PASSWORD', ''),
            'from_email' => env('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
            'from_name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Liberty Baptist Church')),
            'auth' => (bool)env('MAIL_AUTH', true),
            'debug' => (int)env('MAIL_DEBUG', 0),
        ],
        'test' => [
            'host' => env('MAIL_HOST', ''),
            'port' => (int)env('MAIL_PORT', 587),
            'encryption' => env('MAIL_ENCRYPTION', ''),
            'username' => env('MAIL_USERNAME', ''),
            'password' => env('MAIL_PASSWORD', ''),
            'from_email' => env('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
            'from_name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Liberty Baptist Church')),
            'auth' => (bool)env('MAIL_AUTH', true),
            'debug' => (int)env('MAIL_DEBUG', 0),
        ],
        'production' => [
            'host' => env('MAIL_HOST', ''),
            'port' => (int)env('MAIL_PORT', 587),
            'encryption' => env('MAIL_ENCRYPTION', ''),
            'username' => env('MAIL_USERNAME', ''),
            'password' => env('MAIL_PASSWORD', ''),
            'from_email' => env('MAIL_FROM_ADDRESS', 'no-reply@example.com'),
            'from_name' => env('MAIL_FROM_NAME', env('APP_NAME', 'Liberty Baptist Church')),
            'auth' => (bool)env('MAIL_AUTH', true),
            'debug' => (int)env('MAIL_DEBUG', 0),
        ],
    ],
];


