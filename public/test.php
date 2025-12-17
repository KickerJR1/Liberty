<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;

error_reporting(E_ALL);
ini_set('display_errors', '1');

require __DIR__ . '/../vendor/autoload.php';

// Default to the test environment if nothing is set.
if (!env('APP_ENV')) {
    putenv('APP_ENV=test');
    $_ENV['APP_ENV'] = 'test';
    $_SERVER['APP_ENV'] = 'test';
}

$env = env('APP_ENV', 'test');
$checks = [];

$checks[] = ['label' => 'PHP version', 'status' => 'ok', 'message' => PHP_VERSION];
$checks[] = ['label' => 'Environment', 'status' => 'ok', 'message' => $env];

// Required extensions for this app stack.
$requiredExtensions = ['pdo', 'pdo_mysql', 'mbstring', 'gd', 'json', 'xml', 'curl', 'openssl'];
foreach ($requiredExtensions as $ext) {
    $checks[] = [
        'label' => "Extension: {$ext}",
        'status' => extension_loaded($ext) ? 'ok' : 'fail',
        'message' => extension_loaded($ext) ? 'Loaded' : 'Missing',
    ];
}

// Database connectivity check.
try {
    $dbConfig = config_env('database', []);
    if (!$dbConfig) {
        throw new RuntimeException('Database config not found for environment: ' . $env);
    }

    $pdo = Database::connection();
    $pdo->query('SELECT 1');

    $checks[] = [
        'label' => 'Database connection',
        'status' => 'ok',
        'message' => sprintf(
            'Connected to %s@%s/%s',
            $dbConfig['username'] ?? '?',
            $dbConfig['host'] ?? '?',
            $dbConfig['database'] ?? '?'
        ),
    ];
} catch (Throwable $e) {
    $checks[] = [
        'label' => 'Database connection',
        'status' => 'fail',
        'message' => $e->getMessage(),
    ];
}

// Writable directories needed by the app.
$writableDirs = [
    'logs' => realpath(__DIR__ . '/../logs') ?: (__DIR__ . '/../logs'),
    'var' => realpath(__DIR__ . '/../var') ?: (__DIR__ . '/../var'),
];

foreach ($writableDirs as $name => $path) {
    $checks[] = [
        'label' => "Writable: {$name}",
        'status' => is_writable($path) ? 'ok' : 'fail',
        'message' => is_writable($path) ? 'Writable' : "Not writable ({$path})",
    ];
}

// Simple mail check: verify PHPMailer classes are autoloadable.
try {
    class_exists(\PHPMailer\PHPMailer\PHPMailer::class);
    $checks[] = ['label' => 'PHPMailer autoload', 'status' => 'ok', 'message' => 'Available'];
} catch (Throwable $e) {
    $checks[] = ['label' => 'PHPMailer autoload', 'status' => 'fail', 'message' => $e->getMessage()];
}

// Redis config sanity (no connection attempt here).
try {
    $redisConfig = config_env('redis', []);
    $checks[] = [
        'label' => 'Redis config',
        'status' => $redisConfig ? 'ok' : 'warn',
        'message' => $redisConfig ? 'Config loaded' : 'No redis config for this environment',
    ];
} catch (Throwable $e) {
    $checks[] = ['label' => 'Redis config', 'status' => 'fail', 'message' => $e->getMessage()];
}

?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>LBC Test Environment Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 2rem; background: #f7f9fb; color: #223; }
        h1 { margin-bottom: 0.25rem; }
        p { margin-top: 0; color: #556; }
        table { border-collapse: collapse; width: 100%; max-width: 800px; background: #fff; box-shadow: 0 2px 6px rgba(0,0,0,0.08); }
        th, td { padding: 0.75rem 1rem; border-bottom: 1px solid #e5e9f0; text-align: left; }
        th { background: #eef2f7; }
        .status { font-weight: bold; }
        .ok { color: #1b7a1b; }
        .fail { color: #b00020; }
        .warn { color: #c17d00; }
        .footnote { margin-top: 1rem; color: #667; }
    </style>
</head>
<body>
    <h1>LBC Test Environment Check</h1>
    <p>This page verifies PHP execution, key extensions, database connectivity, and basic app prerequisites.</p>

    <table>
        <thead>
            <tr>
                <th>Check</th>
                <th>Status</th>
                <th>Details</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($checks as $check): ?>
            <tr>
                <td><?php echo htmlspecialchars($check['label'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td class="status <?php echo htmlspecialchars($check['status'], ENT_QUOTES, 'UTF-8'); ?>">
                    <?php echo strtoupper(htmlspecialchars($check['status'], ENT_QUOTES, 'UTF-8')); ?>
                </td>
                <td><?php echo htmlspecialchars($check['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <p class="footnote">
        If any item is marked FAIL, resolve it before proceeding. Once verified, remove this file from the server.
    </p>
</body>
</html>
