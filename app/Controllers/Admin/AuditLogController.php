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
use Dompdf\Dompdf;
use PDO;

/**
 * Controller for AuditLogController.
 */
class AuditLogController extends BaseController
{
    private PDO $pdo;
    private const PER_PAGE_OPTIONS = [50, 100, 250];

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
        $this->requirePermission('admin/audit-log');
        $filters = $this->collectFilters();
        $format = strtolower((string)$this->request->query('export', ''));

        if ($format === 'csv') {
            $this->exportCsv($filters);
            return;
        }

        if ($format === 'pdf') {
            $this->exportPdf($filters);
            return;
        }

        [$logs, $meta] = $this->fetchLogs($filters);

        $this->view('admin/audit_logs/index', [
            'logs' => $logs,
            'meta' => $meta,
        ], [
            'title' => 'Audit Log Viewer',
        ]);
    }

    /**
     * Handle data.
     * @return void
     */
    public function data(): void
    {
        $this->requirePermission('admin/audit-log');
        $filters = $this->collectFilters();
        [$logs, $meta] = $this->fetchLogs($filters);
        $this->json([
            'logs' => $logs,
            'meta' => $meta,
        ]);
    }

    private function collectFilters(): array
    {
        return [
            'user' => trim((string)$this->request->query('user', '')),
            'method' => strtoupper(trim((string)$this->request->query('method', ''))),
            'path' => trim((string)$this->request->query('path', '')),
            'ip' => trim((string)$this->request->query('ip', '')),
            'date_from' => trim((string)$this->request->query('date_from', '')),
            'date_to' => trim((string)$this->request->query('date_to', '')),
            'per_page' => (int)$this->request->query('per_page', 100),
            'page' => (int)$this->request->query('page', 1),
        ];
    }

    private function fetchLogs(array $filters): array
    {
        $conditions = [];
        $params = [];

        if ($filters['user'] !== '') {
            $conditions[] = 'username LIKE :user';
            $params[':user'] = '%' . $filters['user'] . '%';
        }
        if ($filters['method'] !== '') {
            $conditions[] = 'method = :method';
            $params[':method'] = substr($filters['method'], 0, 10);
        }
        if ($filters['path'] !== '') {
            $conditions[] = 'path LIKE :path';
            $params[':path'] = '%' . $filters['path'] . '%';
        }
        if ($filters['ip'] !== '') {
            $conditions[] = 'ip_address LIKE :ip';
            $params[':ip'] = '%' . $filters['ip'] . '%';
        }
        if ($filters['date_from'] !== '') {
            $conditions[] = 'created_at >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = 'created_at <= :date_to';
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        $whereSql = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $perPage = $filters['per_page'];
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 100;
        }
        $page = max(1, $filters['page']);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM audit_logs {$whereSql} ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM audit_logs {$whereSql}");
        foreach ($params as $key => $val) {
            $countStmt->bindValue($key, $val);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        return [
            $logs,
            [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int)max(1, ceil($total / $perPage)),
                'filters' => $filters,
                'per_page_options' => self::PER_PAGE_OPTIONS,
            ],
        ];
    }

    private function exportCsv(array $filters): void
    {
        [$logs] = $this->fetchLogs(array_merge($filters, ['per_page' => 1000, 'page' => 1]));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="audit_logs_' . date('Ymd_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['Timestamp', 'User', 'Method', 'Path', 'IP', 'User Agent']);
        foreach ($logs as $log) {
            fputcsv($out, [
                $log['created_at'],
                $log['username'] ?? 'Guest',
                $log['method'],
                $log['path'],
                $log['ip_address'],
                $log['user_agent'],
            ]);
        }
        fclose($out);
        exit;
    }

    private function exportPdf(array $filters): void
    {
        [$logs] = $this->fetchLogs(array_merge($filters, ['per_page' => 200, 'page' => 1]));
        $html = '<h2>Audit Logs</h2><table width="100%" border="1" cellpadding="4" cellspacing="0">'
            . '<thead><tr><th>Timestamp</th><th>User</th><th>Method</th><th>Path</th><th>IP</th></tr></thead><tbody>';
        foreach ($logs as $log) {
            $html .= '<tr>'
                . '<td>' . htmlspecialchars($log['created_at']) . '</td>'
                . '<td>' . htmlspecialchars($log['username'] ?? 'Guest') . '</td>'
                . '<td>' . htmlspecialchars($log['method']) . '</td>'
                . '<td>' . htmlspecialchars($log['path']) . '</td>'
                . '<td>' . htmlspecialchars($log['ip_address'] ?? '-') . '</td>'
                . '</tr>';
        }
        $html .= '</tbody></table>';

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream('audit_logs_' . date('Ymd_His') . '.pdf');
        exit;
    }
}
