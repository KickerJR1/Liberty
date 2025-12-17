<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for StatsService.
 */
namespace App\Services;

use App\Core\Auth;
use PDO;

class StatsService
{
    private PDO $pdo;
    private Auth $auth;

    public function __construct(PDO $pdo, Auth $auth)
    {
        $this->pdo = $pdo;
        $this->auth = $auth;
    }

    public function quickStats(): array
    {
        try {
            $this->auth->ensureUserSessionStore();
        } catch (\Throwable $e) {
            // ignore
        }

        return [
            'users' => $this->scalar("SELECT COUNT(*) FROM users"),
            'pages' => $this->scalar("SELECT COUNT(*) FROM menu WHERE visible = 1"),
            'roles' => $this->scalar("SELECT COUNT(*) FROM roles"),
            'active' => $this->countActiveSessions(),
            'pending_requests' => $this->countPendingRequests(),
        ];
    }

    private function scalar(string $query): int
    {
        try {
            return (int)$this->pdo->query($query)->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function countActiveSessions(): int
    {
        try {
            $stmt = $this->pdo->query("
                SELECT COUNT(DISTINCT user_id)
                FROM user_sessions
                WHERE last_activity >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
            ");
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function countPendingRequests(): int
    {
        try {
            $verifications = new UserVerificationService($this->pdo);
            $verifications->ensureStorage();
            $stmt = $this->pdo->query("
                SELECT COUNT(*)
                FROM users u
                LEFT JOIN user_verifications uv ON uv.user_id = u.id
                WHERE u.is_approved = 0
                  AND (uv.user_id IS NULL OR uv.verified_at IS NOT NULL)
            ");
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
