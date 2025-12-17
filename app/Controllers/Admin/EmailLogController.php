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
 * Controller for EmailLogController.
 */
class EmailLogController extends BaseController
{
    private PDO $pdo;
    private const PER_PAGE_OPTIONS = [25, 50, 100];

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->ensureAllowedRole();
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requirePermission('admin/email-log');
        $filters = $this->collectFilters();

        if ($this->request->isPost() && $this->request->input('delete_log')) {
            $this->validateCsrfToken();
            $this->deleteLog((int)$this->request->input('delete_log'));
        }

        [$logs, $meta] = $this->fetchLogs($filters);

        $this->view('admin/email_logs/index', [
            'logs' => $logs,
            'meta' => $meta,
        ], [
            'title' => 'Email History',
        ]);
    }

    private function collectFilters(): array
    {
        return [
            'q' => trim((string)$this->request->query('q', '')),
            'date_from' => trim((string)$this->request->query('date_from', '')),
            'date_to' => trim((string)$this->request->query('date_to', '')),
            'per_page' => (int)$this->request->query('per_page', 50),
            'page' => (int)$this->request->query('page', 1),
            'sort' => $this->request->query('sort', 'sent_at'),
            'direction' => strtoupper($this->request->query('direction', 'DESC')),
        ];
    }

    private function fetchLogs(array $filters): array
    {
        $conditions = [];
        $params = [];

        if ($filters['q'] !== '') {
            $conditions[] = '(subject LIKE :q OR body LIKE :q OR recipients LIKE :q)';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        if ($filters['date_from'] !== '') {
            $conditions[] = 'sent_at >= :from';
            $params[':from'] = $filters['date_from'] . ' 00:00:00';
        }
        if ($filters['date_to'] !== '') {
            $conditions[] = 'sent_at <= :to';
            $params[':to'] = $filters['date_to'] . ' 23:59:59';
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $sortColumn = in_array($filters['sort'], ['sent_at', 'sender_name', 'subject'], true) ? $filters['sort'] : 'sent_at';
        $direction = $filters['direction'] === 'ASC' ? 'ASC' : 'DESC';

        $perPage = in_array($filters['per_page'], self::PER_PAGE_OPTIONS, true) ? $filters['per_page'] : 50;
        $page = max(1, $filters['page']);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT * FROM email_logs {$where} ORDER BY {$sortColumn} {$direction} LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM email_logs {$where}");
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        return [
            $logs,
            [
                'filters' => $filters,
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => max(1, (int)ceil($total / $perPage)),
                'per_page_options' => self::PER_PAGE_OPTIONS,
                'sort' => $sortColumn,
                'direction' => $direction,
            ],
        ];
    }

    private function deleteLog(int $logId): void
    {
        if ($logId <= 0) {
            return;
        }
        $stmt = $this->pdo->prepare("DELETE FROM email_logs WHERE id = :id");
        $stmt->execute([':id' => $logId]);
    }

    private function ensureAllowedRole(): void
    {
        $user = $this->app->auth()->currentUser();
        if (!$user) {
            $this->abort(403, 'Unauthorized');
        }
        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)$user['id']));
        if (!in_array('administrator', $roles, true) && !in_array('pastor', $roles, true)) {
            $this->abort(403, 'You do not have permission to view email logs.');
        }
    }
}
