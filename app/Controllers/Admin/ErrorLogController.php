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
use Throwable;

/**
 * Controller for ErrorLogController.
 */
class ErrorLogController extends BaseController
{
    private PDO $pdo;
    private const PER_PAGE_OPTIONS = [25, 50, 100, 200];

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
        $this->requirePermission('admin/error-logs');
        $filters = $this->collectFilters();

        if ($this->request->query('export') === 'csv') {
            $this->exportCsv($filters);
            return;
        }

        $error = '';
        $success = '';

        if ($this->request->isPost() && $this->request->input('action') === 'update_status') {
            try {
                $this->processStatusUpdate();
                $success = 'Selected records updated.';
            } catch (Throwable $e) {
                $error = 'Unable to update records: ' . $e->getMessage();
                $this->app->errorLogger()->log('error', $error, [
                    'class_name' => static::class,
                    'method_name' => __METHOD__,
                ]);
            }
        }

        [$logs, $meta] = $this->fetchLogs($filters);

        $this->view('admin/error_logs/index', [
            'logs' => $logs,
            'meta' => $meta,
            'error' => $error,
            'success' => $success,
            'searchTerms' => $this->extractSearchTerms($meta['filters']['q'] ?? ''),
            'statusOptions' => ['open', 'acknowledged', 'ignored'],
        ], [
            'title' => 'Error Analytics',
        ]);
    }

    private function fetchLogs(array $filters): array
    {
        $sort = $this->request->query('sort', 'created_at');
        $direction = strtoupper($this->request->query('direction', 'DESC'));
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            $direction = 'DESC';
        }

        $perPage = (int)($this->request->query('per_page') ?? 50);
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 50;
        }
        $page = max(1, (int)$this->request->query('page', 1));

        [$conditions, $params] = $this->buildConditions($filters);

        $validSorts = ['created_at', 'level', 'status', 'status_code', 'username'];
        if (!in_array($sort, $validSorts, true)) {
            $sort = 'created_at';
        }

        $sql = 'SELECT * FROM error_logs';
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= sprintf(' ORDER BY %s %s', $this->quote($sort), $direction);
        $sql .= ' LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countSql = 'SELECT COUNT(*) FROM error_logs';
        if ($conditions) {
            $countSql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        return [
            $logs,
            [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => (int)max(1, ceil($total / $perPage)),
                'sort' => $sort,
                'direction' => $direction,
                'filters' => $filters,
                'per_page_options' => self::PER_PAGE_OPTIONS,
            ],
        ];
    }

    private function collectFilters(): array
    {
        return [
            'q' => trim((string)$this->request->query('q', '')),
            'status' => $this->request->query('status'),
            'level' => $this->request->query('level'),
            'user' => $this->request->query('user'),
            'class' => $this->request->query('class'),
            'code' => $this->request->query('code'),
            'date_from' => $this->request->query('date_from'),
            'date_to' => $this->request->query('date_to'),
        ];
    }

    private function buildConditions(array $filters): array
    {
        $conditions = [];
        $params = [];
        $i = 0;

        if ($filters['status']) {
            $conditions[] = 'status = :status';
            $params[':status'] = $filters['status'];
        }
        if ($filters['level']) {
            $conditions[] = 'level = :level';
            $params[':level'] = $filters['level'];
        }
        if ($filters['user']) {
            $conditions[] = 'username LIKE :user';
            $params[':user'] = '%' . $filters['user'] . '%';
        }
        if ($filters['class']) {
            $conditions[] = 'class_name LIKE :class';
            $params[':class'] = '%' . $filters['class'] . '%';
        }
        if ($filters['code']) {
            $conditions[] = 'status_code = :code';
            $params[':code'] = (int)$filters['code'];
        }
        if ($filters['date_from']) {
            $conditions[] = 'created_at >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if ($filters['date_to']) {
            $conditions[] = 'created_at <= :date_to';
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        if ($filters['q']) {
            $tokens = $this->extractSearchTerms($filters['q']);
            foreach ($tokens as $token) {
                $key = ':search' . $i;
                $soundKey = ':sound' . $i;
                $conditions[] = sprintf(
                    '(message LIKE %1$s OR context LIKE %1$s OR username LIKE %1$s OR class_name LIKE %1$s OR function_name LIKE %1$s OR request_uri LIKE %1$s OR SOUNDEX(class_name) = SOUNDEX(%2$s) OR SOUNDEX(function_name) = SOUNDEX(%2$s) OR SOUNDEX(username) = SOUNDEX(%2$s))',
                    $key,
                    $soundKey
                );
                $params[$key] = '%' . $token . '%';
                $params[$soundKey] = $token;
                $i++;
            }
        }

        return [$conditions, $params];
    }

    private function extractSearchTerms(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }
        $parts = preg_split('/\s+/', $raw);
        return array_values(array_filter($parts, fn ($part) => strlen($part) >= 2));
    }

    private function processStatusUpdate(): void
    {
        $ids = array_filter(array_map('intval', (array)$this->request->input('ids', [])));
        $status = $this->request->input('new_status', 'acknowledged');
        $note = trim((string)$this->request->input('note', ''));

        if (empty($ids)) {
            throw new \InvalidArgumentException('Select at least one error log.');
        }

        if (!in_array($status, ['open', 'acknowledged', 'ignored'], true)) {
            throw new \InvalidArgumentException('Unknown status.');
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = "UPDATE error_logs SET status = ?, resolution_note = ?, updated_at = NOW() WHERE id IN ({$in})";
        $stmt = $this->pdo->prepare($sql);
        $params = array_merge([$status, $note ?: null], $ids);
        $stmt->execute($params);
    }

    private function quote(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function exportCsv(array $filters): void
    {
        [$conditions, $params] = $this->buildConditions($filters);
        $sort = $this->request->query('sort', 'created_at');
        $direction = strtoupper($this->request->query('direction', 'DESC'));
        if (!in_array($direction, ['ASC', 'DESC'], true)) {
            $direction = 'DESC';
        }
        $validSorts = ['created_at', 'level', 'status', 'status_code', 'username'];
        if (!in_array($sort, $validSorts, true)) {
            $sort = 'created_at';
        }

        $sql = 'SELECT id, created_at, level, status, status_code, username, class_name, function_name, message, request_uri, http_method, ip_address, resolution_note FROM error_logs';
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= sprintf(' ORDER BY %s %s', $this->quote($sort), $direction);

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="error_logs_' . date('Ymd_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, [
            'ID', 'Timestamp', 'Level', 'Status', 'HTTP Code', 'User',
            'Class', 'Function', 'Message', 'Request URI', 'Method', 'IP', 'Resolution Note'
        ]);

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            fputcsv($out, [
                $row['id'],
                $row['created_at'],
                $row['level'],
                $row['status'],
                $row['status_code'],
                $row['username'],
                $row['class_name'],
                $row['function_name'],
                $row['message'],
                $row['request_uri'],
                $row['http_method'],
                $row['ip_address'],
                $row['resolution_note'],
            ]);
        }

        fclose($out);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Exported error logs to CSV.');
        exit;
    }
}
