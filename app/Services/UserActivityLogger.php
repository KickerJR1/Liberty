<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for UserActivityLogger.
 */
namespace App\Services;

use PDO;
use PDOException;

class UserActivityLogger
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function log(?int $userId, ?string $username, string $eventType): void
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO user_activity_logs (user_id, username, event_type, ip_address, user_agent)
                VALUES (:uid, :uname, :event, :ip, :agent)
            ");
            $stmt->execute([
                'uid' => $userId,
                'uname' => $username,
                'event' => $eventType,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                'agent' => isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 500) : null,
            ]);
        } catch (PDOException $e) {
            error_log('[UserActivityLogger] Failed to log event: ' . $e->getMessage());
        }
    }
}
