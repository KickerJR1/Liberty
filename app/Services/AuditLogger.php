<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for AuditLogger.
 */
namespace App\Services;

use App\Core\Auth;
use App\Core\Request;
use PDO;
use PDOException;

class AuditLogger
{
    private PDO $pdo;
    private Request $request;
    private Auth $auth;
    private bool $tableReady = false;

    public function __construct(PDO $pdo, Request $request, Auth $auth)
    {
        $this->pdo = $pdo;
        $this->request = $request;
        $this->auth = $auth;
    }

    public function log(): void
    {
        if (!$this->shouldLog()) {
            return;
        }

        $this->ensureTable();
        $user = $this->auth->currentUser();
        $path = $this->request->uri();

        $data = [
            'user_id' => $user['id'] ?? null,
            'username' => $user['username'] ?? null,
            'method' => $this->request->method(),
            'path' => $path,
            'query_string' => http_build_query($this->request->query()),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'referer' => $_SERVER['HTTP_REFERER'] ?? null,
        ];

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO audit_logs (user_id, username, method, path, query_string, ip_address, user_agent, referer)
                VALUES (:user_id, :username, :method, :path, :query, :ip, :agent, :referer)
            ");
            $stmt->execute([
                ':user_id' => $data['user_id'],
                ':username' => $data['username'],
                ':method' => substr($data['method'], 0, 10),
                ':path' => substr($data['path'], 0, 255),
                ':query' => $data['query_string'],
                ':ip' => $data['ip_address'],
                ':agent' => $data['user_agent'],
                ':referer' => $data['referer'],
            ]);
        } catch (PDOException $e) {
            error_log('[AuditLogger] Failed to write audit log: ' . $e->getMessage());
        }
    }

    private function shouldLog(): bool
    {
        $path = $this->request->uri();
        if (str_starts_with($path, '/assets')
            || str_starts_with($path, '/css')
            || str_starts_with($path, '/js')
            || str_starts_with($path, '/images')
            || $path === '/admin/dashboard/data'
        ) {
            return false;
        }

        if ($this->request->method() === 'OPTIONS') {
            return false;
        }

        return true;
    }

    private function ensureTable(): void
    {
        if ($this->tableReady) {
            return;
        }

        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS audit_logs (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    user_id INT NULL,
                    username VARCHAR(150) NULL,
                    method VARCHAR(10) NOT NULL,
                    path VARCHAR(255) NOT NULL,
                    query_string TEXT NULL,
                    ip_address VARCHAR(45) NULL,
                    user_agent VARCHAR(500) NULL,
                    referer VARCHAR(500) NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    KEY idx_audit_logs_path (path),
                    KEY idx_audit_logs_user (user_id),
                    KEY idx_audit_logs_created (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $this->tableReady = true;
        } catch (PDOException $e) {
            $this->tableReady = false;
            error_log('[AuditLogger] Failed to ensure audit_logs table: ' . $e->getMessage());
        }
    }
}
