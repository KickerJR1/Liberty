<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for UserVerificationService.
 */
namespace App\Services;

use PDO;

class UserVerificationService
{
    private PDO $pdo;
    private bool $tableReady = false;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function generateToken(int $userId): string
    {
        $this->ensureTable();
        $token = bin2hex(random_bytes(32));

        $stmt = $this->pdo->prepare("
            INSERT INTO user_verifications (user_id, token, verified_at, created_at)
            VALUES (:uid, :token, NULL, NOW())
            ON DUPLICATE KEY UPDATE
                token = VALUES(token),
                verified_at = NULL,
                created_at = NOW()
        ");
        $stmt->execute([
            'uid' => $userId,
            'token' => $token,
        ]);

        return $token;
    }

    public function verifyByToken(string $token): ?int
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare("SELECT user_id FROM user_verifications WHERE token = :token LIMIT 1");
        $stmt->execute(['token' => $token]);
        $userId = $stmt->fetchColumn();
        if (!$userId) {
            return null;
        }

        $update = $this->pdo->prepare("
            UPDATE user_verifications
            SET verified_at = NOW()
            WHERE user_id = :uid
        ");
        $update->execute(['uid' => $userId]);

        return (int)$userId;
    }

    public function isVerified(int $userId): bool
    {
        $this->ensureTable();
        $stmt = $this->pdo->prepare("
            SELECT verified_at
            FROM user_verifications
            WHERE user_id = :uid
            LIMIT 1
        ");
        $stmt->execute(['uid' => $userId]);
        $verifiedAt = $stmt->fetchColumn();
        return $verifiedAt !== false && $verifiedAt !== null;
    }

    public function pendingFilterClause(): string
    {
        $this->ensureTable();
        return "(uv.user_id IS NULL OR uv.verified_at IS NOT NULL)";
    }

    public function ensureStorage(): void
    {
        $this->ensureTable();
    }

    private function ensureTable(): void
    {
        if ($this->tableReady) {
            return;
        }

        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS user_verifications (
                user_id INT NOT NULL PRIMARY KEY,
                token VARCHAR(128) NOT NULL,
                verified_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_verifications_token (token)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->tableReady = true;
    }
}
