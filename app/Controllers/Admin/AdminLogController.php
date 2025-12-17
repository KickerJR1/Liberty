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
 * Controller for AdminLogController.
 */
class AdminLogController extends BaseController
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
        $this->requirePermission('admin.admin_log');

        if ($this->request->query('ajax') === '1') {
            $this->json($this->fetchLogs());
            return;
        }

        if ($this->request->query('export') === 'csv') {
            $this->exportCsv();
            return;
        }

        $this->view('admin/logs/index', [], [
            'title' => 'Admin Action Log',
        ]);
    }

    private function fetchLogs(): array
    {
        $filters = [
            'username' => trim((string)$this->request->query('username', '')),
            'action' => trim((string)$this->request->query('action', '')),
            'start' => trim((string)$this->request->query('start', '')),
            'end' => trim((string)$this->request->query('end', '')),
        ];

        $where = [];
        $params = [];

        if ($filters['username'] !== '') {
            $where[] = "username LIKE :u";
            $params['u'] = '%' . $filters['username'] . '%';
        }
        if ($filters['action'] !== '') {
            $where[] = "action LIKE :a";
            $params['a'] = '%' . $filters['action'] . '%';
        }
        if ($filters['start'] !== '') {
            $where[] = "DATE(created_at) >= :s";
            $params['s'] = $filters['start'];
        }
        if ($filters['end'] !== '') {
            $where[] = "DATE(created_at) <= :e";
            $params['e'] = $filters['end'];
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $this->pdo->prepare("SELECT * FROM admin_log {$whereSql} ORDER BY created_at DESC LIMIT 200");
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function exportCsv(): void
    {
        $stmt = $this->pdo->query("SELECT username, action, ip_address, created_at FROM admin_log ORDER BY created_at DESC");
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="admin_log_' . date('Ymd_His') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['Username', 'Action', 'IP Address', 'Created At']);
        foreach ($stmt as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        exit;
    }
}
