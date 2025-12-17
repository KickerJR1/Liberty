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
use PDO;

/**
 * Controller for DashboardController.
 */
class DashboardController extends BaseController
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
        $this->requirePermission('admin/dashboard');

        $stats = $this->fetchStats();
        $recentLogins = $this->recentLogins();
        $healthData = $this->healthSeries();

        $this->view('admin/dashboard/index', [
            'stats' => $stats,
            'recentLogins' => $recentLogins,
            'healthData' => $healthData,
        ], [
            'title' => 'Admin Dashboard',
        ]);
    }

    /**
     * Handle data.
     * @return void
     */
    public function data(): void
    {
        $this->requirePermission('admin/dashboard');

        $this->json([
            'stats' => $this->fetchStats(),
            'recentLogins' => $this->recentLogins(),
            'health' => $this->healthSeries(),
        ]);
    }

    private function fetchStats(): array
    {
        $totalUsers = $this->scalar('SELECT COUNT(*) FROM users');
        $pendingRequests = $this->scalar('SELECT COUNT(*) FROM users WHERE is_approved = 0');
        $activeSessions = $this->scalar('SELECT COUNT(*) FROM user_sessions');

        $failed24hStmt = $this->pdo->prepare("
            SELECT COUNT(*) FROM user_activity_logs
            WHERE event_type = 'login_failed' AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
        ");
        $failed24h = 0;
        try {
            $failed24hStmt->execute();
            $failed24h = (int)$failed24hStmt->fetchColumn();
        } catch (\Throwable $e) {
            $failed24h = 0;
        }

        return [
            'totalUsers' => $totalUsers,
            'pendingRequests' => $pendingRequests,
            'activeSessions' => $activeSessions,
            'failedLogins24h' => $failed24h,
        ];
    }

    private function recentLogins(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT username, event_type, ip_address, created_at
            FROM user_activity_logs
            WHERE event_type IN ('login', 'login_failed', 'logout')
            ORDER BY created_at DESC
            LIMIT 10
        ");
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['created_at'] = date('Y-m-d H:i:s', strtotime($row['created_at']));
        }
        return $rows;
    }

    private function healthSeries(): array
    {
        $startDate = date('Y-m-d', strtotime('-6 days'));
        $stmt = $this->pdo->prepare("
            SELECT DATE(created_at) AS day, event_type, COUNT(*) AS total
            FROM user_activity_logs
            WHERE event_type IN ('login', 'login_failed')
              AND created_at >= :start
            GROUP BY day, event_type
            ORDER BY day ASC
        ");
        $stmt->execute(['start' => $startDate . ' 00:00:00']);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $labels = [];
        $success = [];
        $failed = [];
        $map = [];
        foreach ($rows as $row) {
            $map[$row['day']][$row['event_type']] = (int)$row['total'];
        }

        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('M j', strtotime($day));
            $success[] = $map[$day]['login'] ?? 0;
            $failed[] = $map[$day]['login_failed'] ?? 0;
        }

        $totalSuccess = array_sum($success);
        $totalFailed = array_sum($failed);
        $summary = $totalSuccess >= $totalFailed
            ? 'System looks healthy overall.'
            : 'High number of failed logins detected.';

        return [
            'labels' => $labels,
            'success' => $success,
            'failed' => $failed,
            'summary' => $summary,
        ];
    }

    private function scalar(string $sql): int
    {
        try {
            return (int)$this->pdo->query($sql)->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}
