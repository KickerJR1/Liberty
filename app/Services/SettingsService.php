<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for SettingsService.
 */
namespace App\Services;

use App\Core\Config;
use PDO;

class SettingsService
{
    private PDO $pdo;
    private bool $tableReady = false;
    private array $cache = [];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function get(string $key, $default = null)
    {
        $this->ensureTable();
        if (array_key_exists($key, $this->cache)) {
            return $this->cache[$key];
        }

        $stmt = $this->pdo->prepare("SELECT setting_value FROM site_settings WHERE setting_key = :key LIMIT 1");
        $stmt->execute(['key' => $key]);
        $value = $stmt->fetchColumn();

        if ($value === false) {
            return $default;
        }

        $decoded = json_decode($value, true);
        $this->cache[$key] = $decoded ?? $value;
        return $this->cache[$key];
    }

    public function set(string $key, $value): void
    {
        $this->ensureTable();
        $stored = is_scalar($value) ? (string)$value : json_encode($value);
        $stmt = $this->pdo->prepare("
            INSERT INTO site_settings (setting_key, setting_value)
            VALUES (:key, :value)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");
        $stmt->execute(['key' => $key, 'value' => $stored]);
        $this->cache[$key] = $value;
    }

    public function mailConfig(): array
    {
        $defaults = Config::get('mail', []);
        $stored = $this->get('mail_settings', []);

        if (is_array($stored)) {
            return array_merge($defaults, $stored);
        }

        return $defaults;
    }

    private function ensureTable(): void
    {
        if ($this->tableReady) {
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS site_settings (
                setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
                setting_value TEXT NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->tableReady = true;
    }
}
