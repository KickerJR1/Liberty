<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers\Admin;

use App\Core\App;
use App\Support\AccessLevel;
use PDO;

/**
 * Controller for SessionMonitorController.
 */
class SessionMonitorController extends BaseController
{
    private PDO $pdo;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requirePermission('admin/sessions/active', AccessLevel::READ);
        try {
            $this->app->auth()->ensureSessionControlTables();
        } catch (\Throwable $ignored) {
        }
        $sessions = $this->activeSessions();
        $pollSeconds = $this->pollSeconds();

        $this->view('admin/sessions/index', [
            'sessions' => $sessions,
            'csrfToken' => $this->csrfToken(),
            'pollSeconds' => $pollSeconds,
        ], [
            'title' => 'Active User Sessions',
        ]);
    }

    /**
     * Handle data.
     * @return void
     */
    public function data(): void
    {
        $this->requirePermission('admin/sessions/active', AccessLevel::READ);
        $this->app->auth()->ensureUserSessionStore();
        $this->app->auth()->ensureSessionControlTables();
        $this->json([
            'sessions' => $this->activeSessions(),
            'poll_seconds' => $this->pollSeconds(),
        ]);
    }

    /**
     * Handle terminate.
     * @return void
     */
    public function terminate(): void
    {
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid request method.'], 405);
            return;
        }
        $this->requirePermission('admin/sessions/active', AccessLevel::DELETE);
        $this->validateCsrfToken();

        $sessionId = trim((string)$this->request->input('session_id', ''));
        if ($sessionId === '') {
            $this->json(['error' => 'Missing session identifier.'], 422);
            return;
        }

        try {
            $this->app->auth()->ensureSessionControlTables();
            $stmt = $this->pdo->prepare("INSERT INTO user_session_kills (session_id, created_at) VALUES (:sid, NOW()) ON DUPLICATE KEY UPDATE created_at = VALUES(created_at)");
            $stmt->execute(['sid' => $sessionId]);
            $this->pdo->prepare("DELETE FROM user_sessions WHERE session_id = :sid")->execute(['sid' => $sessionId]);
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Terminated session {$sessionId}.");
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to terminate session.'], 500);
            return;
        }

        $this->json(['success' => true]);
    }

    /**
     * Handle lockUser.
     * @return void
     */
    public function lockUser(): void
    {
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid request method.'], 405);
            return;
        }
        $this->requirePermission('admin/sessions/active', AccessLevel::MODIFY);
        $this->validateCsrfToken();
        $userId = (int)$this->request->input('user_id', 0);
        if ($userId < 1) {
            $this->json(['error' => 'Missing user id.'], 422);
            return;
        }

        try {
            $this->app->auth()->ensureSessionControlTables();
            $stmt = $this->pdo->prepare("INSERT INTO user_session_blocks (user_id, created_at) VALUES (:uid, NOW()) ON DUPLICATE KEY UPDATE created_at = VALUES(created_at)");
            $stmt->execute(['uid' => $userId]);
            $this->pdo->prepare("DELETE FROM user_sessions WHERE user_id = :uid")->execute(['uid' => $userId]);
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Locked all sessions for user {$userId}.");
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to lock user sessions.'], 500);
            return;
        }

        $this->json(['success' => true]);
    }

    /**
     * Handle unlockUser.
     * @return void
     */
    public function unlockUser(): void
    {
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid request method.'], 405);
            return;
        }
        $this->requirePermission('admin/sessions/active', AccessLevel::MODIFY);
        $this->validateCsrfToken();
        $userId = (int)$this->request->input('user_id', 0);
        if ($userId < 1) {
            $this->json(['error' => 'Missing user id.'], 422);
            return;
        }

        try {
            $this->app->auth()->ensureSessionControlTables();
            $this->pdo->prepare("DELETE FROM user_session_blocks WHERE user_id = :uid")->execute(['uid' => $userId]);
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Unlocked sessions for user {$userId}.");
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to unlock user.'], 500);
            return;
        }

        $this->json(['success' => true]);
    }

    private function activeSessions(): array
    {
        try {
            $this->app->auth()->ensureUserSessionStore();
            $this->app->auth()->ensureSessionControlTables();
        } catch (\Throwable $ignored) {
        }

        $stmt = $this->pdo->prepare("
            SELECT us.session_id,
                   us.user_id,
                   us.last_activity,
                   u.username,
                   u.email,
                   GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS roles,
                   CASE WHEN usb.user_id IS NULL THEN 0 ELSE 1 END AS is_locked
            FROM user_sessions us
            INNER JOIN users u ON u.id = us.user_id
            LEFT JOIN user_roles ur ON ur.user_id = u.id
            LEFT JOIN roles r ON r.id = ur.role_id
            LEFT JOIN user_session_blocks usb ON usb.user_id = us.user_id
            WHERE us.last_activity >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
            GROUP BY us.session_id, us.user_id, us.last_activity, u.username, u.email
            ORDER BY us.last_activity DESC
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        return array_map(static function (array $row): array {
            return [
                'session_id' => $row['session_id'],
                'user_id' => (int)$row['user_id'],
                'username' => $row['username'],
                'email' => $row['email'],
                'roles' => $row['roles'],
                'last_activity' => $row['last_activity'],
                'is_locked' => (bool)$row['is_locked'],
            ];
        }, $rows);
    }

    private function pollSeconds(): int
    {
        $seconds = (int)$this->app->settings()->get('session_monitor_poll_seconds', 30);
        if ($seconds < 10) {
            $seconds = 10;
        }
        if ($seconds > 300) {
            $seconds = 300;
        }
        return $seconds;
    }
}
