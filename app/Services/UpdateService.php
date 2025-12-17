<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for UpdateService.
 */
namespace App\Services;

use DateInterval;
use DateTimeImmutable;
use PDO;

class UpdateService
{
    private PDO $pdo;
    private bool $tableReady = false;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(string $title, string $body, ?int $userId, bool $sendEmail): int
    {
        $this->ensureTables();
        $stmt = $this->pdo->prepare("
            INSERT INTO site_updates (title, body, created_by, send_email)
            VALUES (:title, :body, :created_by, :send_email)
        ");
        $stmt->execute([
            'title' => $title,
            'body' => $body,
            'created_by' => $userId,
            'send_email' => $sendEmail ? 1 : 0,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function latest(int $limit = 20): array
    {
        $this->ensureTables();
        $limit = max(1, min($limit, 100));
        $stmt = $this->pdo->prepare("
            SELECT su.id, su.title, su.body, su.created_at, su.created_by, su.send_email,
                   u.username AS author_name
            FROM site_updates su
            LEFT JOIN users u ON u.id = su.created_by
            ORDER BY su.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function recentCount(int $hours = 24): int
    {
        $this->ensureTables();
        $hours = max(1, $hours);
        $threshold = (new DateTimeImmutable())->sub(new DateInterval('PT' . $hours . 'H'))->format('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM site_updates
            WHERE created_at >= :threshold
        ");
        $stmt->execute(['threshold' => $threshold]);
        return (int)$stmt->fetchColumn();
    }

    public function unacknowledgedCount(int $userId, int $hours = 24): int
    {
        $this->ensureTables();
        $hours = max(1, $hours);
        $threshold = (new DateTimeImmutable())->sub(new DateInterval('PT' . $hours . 'H'))->format('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM site_updates su
            LEFT JOIN site_update_acknowledgements sua
              ON sua.update_id = su.id AND sua.user_id = :user
            WHERE sua.update_id IS NULL
              AND su.created_at >= :threshold
        ");
        $stmt->execute([
            'user' => $userId,
            'threshold' => $threshold,
        ]);
        return (int)$stmt->fetchColumn();
    }

    public function unacknowledgedLatest(int $userId, int $limit = 20): array
    {
        $this->ensureTables();
        $limit = max(1, min($limit, 100));
        $stmt = $this->pdo->prepare("
            SELECT su.id, su.title, su.body, su.created_at, su.created_by, su.send_email,
                   u.username AS author_name
            FROM site_updates su
            LEFT JOIN site_update_acknowledgements sua
              ON sua.update_id = su.id AND sua.user_id = :user
            LEFT JOIN users u ON u.id = su.created_by
            WHERE sua.update_id IS NULL
            ORDER BY su.created_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':user', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function acknowledge(int $userId, int $updateId): void
    {
        $this->ensureTables();
        $stmt = $this->pdo->prepare("
            INSERT INTO site_update_acknowledgements (update_id, user_id, acknowledged_at)
            VALUES (:update_id, :user_id, NOW())
            ON DUPLICATE KEY UPDATE acknowledged_at = VALUES(acknowledged_at)
        ");
        $stmt->execute([
            'update_id' => $updateId,
            'user_id' => $userId,
        ]);
    }

    public function acknowledgeAll(int $userId): void
    {
        $this->ensureTables();
        $this->pdo->prepare("
            INSERT INTO site_update_acknowledgements (update_id, user_id, acknowledged_at)
            SELECT su.id, :user_id, NOW()
            FROM site_updates su
            LEFT JOIN site_update_acknowledgements sua
              ON sua.update_id = su.id AND sua.user_id = :user_id
            WHERE sua.update_id IS NULL
        ")->execute(['user_id' => $userId]);
    }

    private function ensureTables(): void
    {
        if ($this->tableReady) {
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS site_updates (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                body TEXT NOT NULL,
                created_by INT NULL,
                send_email TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_site_updates_created (created_at),
                INDEX idx_site_updates_author (created_by)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS site_update_acknowledgements (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                update_id INT UNSIGNED NOT NULL,
                user_id INT UNSIGNED NOT NULL,
                acknowledged_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_update_user (update_id, user_id),
                INDEX idx_ack_user (user_id),
                CONSTRAINT fk_ack_update FOREIGN KEY (update_id) REFERENCES site_updates(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->tableReady = true;
    }
}
