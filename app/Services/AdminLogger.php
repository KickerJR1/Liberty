<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for AdminLogger.
 */
namespace App\Services;

use PDO;
use Exception;

class AdminLogger
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Log an admin action to the admin_log table.
     *
     * @param string $username  The username performing the action
     * @param string $action    Description of what happened
     * @param string|null $ip   Optional IP address override
     */
    public function log(string $username, string $action, ?string $ip = null): void
    {
        try {
            $ip = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            $stmt = $this->pdo->prepare("
                INSERT INTO admin_log (username, action, ip_address)
                VALUES (:username, :action, :ip)
            ");
            $stmt->execute([
                ':username' => $username,
                ':action'   => $action,
                ':ip'       => $ip
            ]);
        } catch (Exception $e) {
            // Fail silently to avoid blocking the admin UI
            error_log('AdminLogger error: ' . $e->getMessage());
        }
    }
}
