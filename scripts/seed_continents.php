<?php
/**
 * Seed the continents table with default values.
 *
 * Run: php scripts/seed_continents.php
 */

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../app/Core/Config.php';
require_once __DIR__ . '/../app/Core/Database.php';

use App\Core\Database;

$pdo = Database::connection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("
    CREATE TABLE IF NOT EXISTS continents (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL UNIQUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

$names = [
    'Africa', 'Antarctica', 'Asia', 'Europe',
    'North America', 'Oceania', 'South America', 'Multinational',
];

$stmt = $pdo->prepare("INSERT IGNORE INTO continents (name) VALUES (:name)");
foreach ($names as $name) {
    $stmt->execute(['name' => $name]);
}

echo "Continents table seeded.\n";
