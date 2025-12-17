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
 * Controller for LoginActivityController.
 */
class LoginActivityController extends BaseController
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
        $this->requirePermission('admin/login-activity');

        $filters = [
            'user' => trim((string)$this->request->query('user', '')),
            'event' => trim((string)$this->request->query('event', '')),
            'date_from' => $this->request->query('date_from'),
            'date_to' => $this->request->query('date_to'),
        ];

        $perPage = (int)$this->request->query('per_page', 50);
        if (!in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = 50;
        }
        $page = max(1, (int)$this->request->query('page', 1));

        [$conditions, $params] = $this->buildConditions($filters);

        $sql = 'SELECT * FROM user_activity_logs';
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= ' ORDER BY created_at DESC';
        $sql .= ' LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $perPage, PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $countSql = 'SELECT COUNT(*) FROM user_activity_logs';
        if ($conditions) {
            $countSql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        $this->view('admin/login_activity/index', [
            'logs' => $logs,
            'filters' => $filters,
            'page' => $page,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'total' => $total,
            'totalPages' => (int)max(1, ceil($total / $perPage)),
        ], [
            'title' => 'Login Activity',
        ]);
    }

    private function buildConditions(array $filters): array
    {
        $conditions = [];
        $params = [];

        if ($filters['user'] !== '') {
            $conditions[] = 'username LIKE :user';
            $params[':user'] = '%' . $filters['user'] . '%';
        }
        if ($filters['event'] !== '') {
            $conditions[] = 'event_type = :event';
            $params[':event'] = $filters['event'];
        }
        if (!empty($filters['date_from'])) {
            $conditions[] = 'created_at >= :date_from';
            $params[':date_from'] = $filters['date_from'] . ' 00:00:00';
        }
        if (!empty($filters['date_to'])) {
            $conditions[] = 'created_at <= :date_to';
            $params[':date_to'] = $filters['date_to'] . ' 23:59:59';
        }

        return [$conditions, $params];
    }
}
