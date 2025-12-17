<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for UserPreferenceService.
 */
namespace App\Services;

use PDO;

class UserPreferenceService
{
    private PDO $pdo;
    private bool $tableReady = false;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function get(int $userId, string $key, $default = null)
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare("
            SELECT pref_value
            FROM user_preferences
            WHERE user_id = :uid AND pref_key = :key
            LIMIT 1
        ");
        $stmt->execute([
            'uid' => $userId,
            'key' => $key,
        ]);
        $value = $stmt->fetchColumn();
        if ($value === false) {
            return $default;
        }
        $decoded = json_decode($value, true);
        return $decoded ?? $value;
    }

    public function set(int $userId, string $key, $value): void
    {
        $this->ensureTable();
        $stored = is_scalar($value) ? (string)$value : json_encode($value);
        $stmt = $this->pdo->prepare("
            INSERT INTO user_preferences (user_id, pref_key, pref_value)
            VALUES (:uid, :key, :value)
            ON DUPLICATE KEY UPDATE pref_value = VALUES(pref_value)
        ");
        $stmt->execute([
            'uid' => $userId,
            'key' => $key,
            'value' => $stored,
        ]);
    }

    private function ensureTable(): void
    {
        if ($this->tableReady) {
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS user_preferences (
                user_id INT NOT NULL,
                pref_key VARCHAR(100) NOT NULL,
                pref_value TEXT NOT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (user_id, pref_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->tableReady = true;
    }
}
