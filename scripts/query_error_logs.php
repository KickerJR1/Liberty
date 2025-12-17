<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  Scripts
 * @brief    Utility script to inspect error logs.
 */

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../app/Core/Config.php';
require_once __DIR__ . '/../app/Core/Database.php';

use App\Core\Database;

$pdo = Database::connection();
$stmt = $pdo->query("SELECT id, message, context, created_at FROM error_logs ORDER BY id DESC LIMIT 10");
foreach ($stmt as $row) {
    echo $row['id'] . ' | ' . $row['message'] . PHP_EOL;
    if (!empty($row['context'])) {
        echo $row['context'] . PHP_EOL;
    }
    echo str_repeat('-', 20) . PHP_EOL;
}
