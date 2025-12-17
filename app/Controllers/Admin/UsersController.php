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
 * Controller for UsersController.
 */
class UsersController extends BaseController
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
        $this->requirePermission('admin/users', AccessLevel::READ);

        $error = $success = '';

        if ($this->request->isPost() && $this->request->input('update_roles')) {
            $this->requirePermission('admin/users', AccessLevel::MODIFY);
            [$error, $success] = $this->updateRoles();
        }

        if ($deleteId = (int)$this->request->query('delete', 0)) {
            $this->requirePermission('admin/users', AccessLevel::DELETE);
            if ($deleteId === (int)($this->app->auth()->currentUser()['id'] ?? 0)) {
                $error = 'You cannot delete your own account.';
            } else {
                $this->pdo->prepare("DELETE FROM users WHERE id = :id")->execute(['id' => $deleteId]);
                $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Deleted user ID #{$deleteId}");
                $success = 'User deleted successfully.';
            }
        }

        $rolesList = $this->pdo->query("SELECT * FROM roles ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

        $search = trim((string)$this->request->query('search', ''));
        $searchSql = '';
        $params = [];
        if ($search !== '') {
            $searchSql = "WHERE u.username LIKE :term OR u.email LIKE :term OR u.fName LIKE :term OR u.lName LIKE :term";
            $params['term'] = '%' . $search . '%';
        }

        $stmt = $this->pdo->prepare("
            SELECT 
                u.id, u.username, u.fName, u.lName, u.email, u.phone,
                GROUP_CONCAT(r.name SEPARATOR ',') AS roles,
                GROUP_CONCAT(r.id SEPARATOR ',') AS role_ids
            FROM users u
            LEFT JOIN user_roles ur ON ur.user_id = u.id
            LEFT JOIN roles r ON ur.role_id = r.id
            $searchSql
            GROUP BY u.id
            ORDER BY u.username ASC
        ");
        $stmt->execute($params);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $this->view('admin/users/index', [
            'users' => $users,
            'rolesList' => $rolesList,
            'search' => $search,
            'error' => $error,
            'success' => $success,
        ], [
            'title' => 'User Directory',
        ]);
    }

    private function updateRoles(): array
    {
        $this->requirePermission('admin/users', AccessLevel::MODIFY);
        $userId = (int)$this->request->input('user_id', 0);
        $newRoles = $this->request->input('roles', []);
        $newRoles = array_map('intval', (array)$newRoles);
        try {
            $this->pdo->prepare("DELETE FROM user_roles WHERE user_id = :uid")->execute(['uid' => $userId]);

            if (!empty($newRoles)) {
                $stmtInsert = $this->pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)");
                foreach ($newRoles as $rid) {
                    $stmtInsert->execute(['uid' => $userId, 'rid' => $rid]);
                }
            }

            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated roles for user #{$userId}.");
            return ['', 'Roles updated successfully.'];
        } catch (\Throwable $e) {
            return ['Unable to update roles: ' . $e->getMessage(), ''];
        }
    }
}
