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
use Exception;
use PDO;

/**
 * Controller for UserManagerController.
 */
class UserManagerController extends BaseController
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
        $this->requirePermission('admin.user_manager');

        $error = '';
        $success = '';

        if ($this->request->isPost()) {
            try {
                if ($this->request->input('create_user')) {
                    $this->createUser();
                    $success = 'User created successfully.';
                } elseif ($this->request->input('update_user')) {
                    $this->updateUser();
                    $success = 'User updated successfully.';
                } elseif ($deleteId = $this->request->input('delete_user')) {
                    $this->deleteUser((int)$deleteId);
                    $success = 'User deleted successfully.';
                }
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }

        [$roles, $users] = $this->loadRolesAndUsers();
        $editUser = $this->loadEditUser();

        $this->view('admin/users/manage', [
            'roles' => $roles,
            'users' => $users,
            'editUser' => $editUser,
            'error' => $error,
            'success' => $success,
        ], [
            'title' => 'User Manager',
        ]);
    }

    private function createUser(): void
    {
        $username = trim($this->request->input('username', ''));
        $email = trim($this->request->input('email', ''));
        $password = $this->request->input('password');
        $roles = (array)$this->request->input('roles', []);

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->pdo->prepare("INSERT INTO users (username, email, password_hash, created_at)
                                     VALUES (:u, :e, :p, NOW())");
        $stmt->execute([':u' => $username, ':e' => $email, ':p' => $hash]);

        $userId = (int)$this->pdo->lastInsertId();
        $this->syncRoles($userId, $roles);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Created new user: {$username}");
    }

    private function updateUser(): void
    {
        $userId = (int)$this->request->input('user_id');
        $email = trim($this->request->input('email', ''));
        $roles = (array)$this->request->input('roles', []);

        $stmt = $this->pdo->prepare("UPDATE users SET email = :e WHERE id = :id");
        $stmt->execute([':e' => $email, ':id' => $userId]);

        $this->syncRoles($userId, $roles);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated user: ID {$userId}");
    }

    private function deleteUser(int $userId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $userId]);
        $this->pdo->prepare("DELETE FROM user_roles WHERE user_id = :id")->execute([':id' => $userId]);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Deleted user ID: {$userId}");
    }

    private function syncRoles(int $userId, array $roles): void
    {
        $roles = array_map('intval', $roles);
        [$roles, $ageRoleId] = $this->normalizeAgeGroupRoles($roles);

        $this->pdo->prepare("DELETE FROM user_roles WHERE user_id = :id")->execute([':id' => $userId]);
        if (!empty($roles)) {
            $stmt = $this->pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)");
            foreach ($roles as $rid) {
                $stmt->execute([':uid' => $userId, ':rid' => (int)$rid]);
            }
        }

        $this->syncMemoryGroupForAgeRole($userId, $ageRoleId);
    }

    private function loadRolesAndUsers(): array
    {
        $roles = $this->pdo->query("SELECT * FROM roles ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        $users = $this->pdo->query("
            SELECT u.id, u.username, COALESCE(u.email, '') AS email,
                   GROUP_CONCAT(r.name SEPARATOR ', ') AS roles
            FROM users u
            LEFT JOIN user_roles ur ON u.id = ur.user_id
            LEFT JOIN roles r ON ur.role_id = r.id
            GROUP BY u.id
            ORDER BY u.username
        ")->fetchAll(PDO::FETCH_ASSOC);

        return [$roles, $users];
    }

    private function loadEditUser(): ?array
    {
        $editId = (int)$this->request->query('edit', 0);
        if (!$editId) {
            return null;
        }

        $stmt = $this->pdo->prepare("SELECT u.*, GROUP_CONCAT(ur.role_id) AS role_ids
                           FROM users u
                           LEFT JOIN user_roles ur ON ur.user_id = u.id
                           WHERE u.id = :id
                           GROUP BY u.id");
        $stmt->execute(['id' => $editId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function normalizeAgeGroupRoles(array $roles): array
    {
        $ageRoles = $this->ageRoleIds();
        $ageRoleIds = array_values($ageRoles);

        $chosenAgeRole = null;
        foreach ($roles as $rid) {
            if (in_array($rid, $ageRoleIds, true)) {
                $chosenAgeRole = $chosenAgeRole ?? $rid;
            }
        }

        // Remove all age roles, then add back the chosen one (if any)
        $roles = array_values(array_filter($roles, static function ($rid) use ($ageRoleIds) {
            return !in_array($rid, $ageRoleIds, true);
        }));
        if ($chosenAgeRole !== null) {
            $roles[] = $chosenAgeRole;
        }

        return [$roles, $chosenAgeRole];
    }

    private function syncMemoryGroupForAgeRole(int $userId, ?int $roleId): void
    {
        if ($roleId === null) {
            $this->clearMemoryGroup($userId);
            return;
        }

        $roleMap = array_flip($this->ageRoleIds());
        $roleKey = $roleMap[$roleId] ?? null;
        if (!$roleKey) {
            return;
        }

        $groupStmt = $this->pdo->prepare("SELECT id FROM bible_memory_groups WHERE LOWER(name) = :name LIMIT 1");
        $groupStmt->execute(['name' => $roleKey]);
        $groupId = $groupStmt->fetchColumn();
        if (!$groupId) {
            return;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO user_memory_groups (user_id, group_id)
            VALUES (:uid, :gid)
            ON DUPLICATE KEY UPDATE group_id = VALUES(group_id)
        ");
        $stmt->execute(['uid' => $userId, 'gid' => (int)$groupId]);
    }

    private function clearMemoryGroup(int $userId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM user_memory_groups WHERE user_id = :uid");
        $stmt->execute(['uid' => $userId]);
    }

    private function ageRoleIds(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $stmt = $this->pdo->query("SELECT id, LOWER(name) AS name FROM roles WHERE LOWER(name) IN ('adult','junior','teen')");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $map = [];
        foreach ($rows as $row) {
            $map[$row['name']] = (int)$row['id'];
        }
        $cache = $map;
        return $cache;
    }
}
