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
use App\Services\AdminLogger;
use App\Services\UserVerificationService;
use PDO;

/**
 * Controller for AccountRequestController.
 */
class AccountRequestController extends BaseController
{
    protected PDO $pdo;
    protected AdminLogger $logger;
    private UserVerificationService $verifications;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->logger = new AdminLogger($this->pdo);
        $this->verifications = new UserVerificationService($this->pdo);
        $this->requireAccountApprovalAccess();
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $error = '';
        $success = '';

        $roleMap = $this->fetchRoleMap();
        $restrictedRoleIds = $this->restrictedRoleIdsForCurrentUser($roleMap);

        if ($this->request->isPost()) {
            $userId = (int)$this->request->input('user_id');
            $selected = array_map('intval', (array)$this->request->input('assign_roles', []));
            try {
                $allowedRoles = $this->filterAllowedRoles($selected, $restrictedRoleIds, $roleMap);
                $this->approveUser($userId, $allowedRoles);
                $success = 'User approved successfully.';
            } catch (\Throwable $e) {
                $error = 'Unable to approve user: ' . $e->getMessage();
            }
        }

        $this->verifications->ensureStorage();

        $pending = $this->pdo->query("
            SELECT u.id, u.username, u.email, u.fName, u.lName, u.phone, u.school, u.parents,
                   u.address, u.city, u.state, u.zip, u.dob, u.interests, u.created_at
            FROM users u
            LEFT JOIN user_verifications uv ON uv.user_id = u.id
            WHERE u.is_approved = 0
              AND (uv.user_id IS NULL OR uv.verified_at IS NOT NULL)
            ORDER BY u.created_at ASC
        ")->fetchAll(PDO::FETCH_ASSOC);

        $this->view('admin/account_requests/index', [
            'pending' => $pending,
            'error' => $error,
            'success' => $success,
            'roles' => $roleMap,
            'restrictedRoleIds' => $restrictedRoleIds,
        ], [
            'title' => 'Account Requests',
        ]);
    }

    private function approveUser(int $userId, array $roleIds): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET is_approved = 1,
                approved_at = NOW(),
                approved_by = :admin
            WHERE id = :id AND is_approved = 0
        ");
        $stmt->execute([
            'admin' => $this->app->auth()->currentUser()['id'] ?? null,
            'id' => $userId,
        ]);
        if ($stmt->rowCount() === 0) {
            throw new \RuntimeException('User already approved or does not exist.');
        }
        $this->assignRoles($userId, $roleIds);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Approved user request #{$userId}");
    }

    private function assignRoles(int $userId, array $roleIds): void
    {
        // Always ensure a default "user" role exists
        $roleIds = array_unique(array_filter($roleIds));
        if (empty($roleIds)) {
            $defaultId = $this->roleIdByName('user');
            if ($defaultId) {
                $roleIds[] = $defaultId;
            }
        }

        if (empty($roleIds)) {
            return;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO user_roles (user_id, role_id)
            VALUES (:uid, :rid)
            ON DUPLICATE KEY UPDATE role_id = role_id
        ");
        foreach ($roleIds as $rid) {
            $stmt->execute(['uid' => $userId, 'rid' => $rid]);
        }
    }

    private function roleIdByName(string $name): ?int
    {
        $stmt = $this->pdo->prepare("SELECT id FROM roles WHERE LOWER(name) = LOWER(:n) LIMIT 1");
        $stmt->execute([':n' => $name]);
        $id = $stmt->fetchColumn();
        return $id ? (int)$id : null;
    }

    private function fetchRoleMap(): array
    {
        $stmt = $this->pdo->query("SELECT id, name FROM roles ORDER BY name");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['id']] = $row['name'];
        }
        return $map;
    }

    private function restrictedRoleIdsForCurrentUser(array $roleMap): array
    {
        $current = $this->app->auth()->currentUser();
        if (!$current) {
            return array_keys($roleMap);
        }

        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)$current['id']));
        $isAdmin = in_array('administrator', $roles, true);
        $isSuper = in_array('super-admin', $roles, true);

        if ($isAdmin || $isSuper) {
            return [];
        }

        $restrictedNames = ['administrator', 'super-admin', 'pastor'];
        $restricted = [];
        foreach ($roleMap as $id => $name) {
            if (in_array(strtolower($name), $restrictedNames, true)) {
                $restricted[] = $id;
            }
        }
        return $restricted;
    }

    private function filterAllowedRoles(array $requested, array $restricted, array $roleMap): array
    {
        $allowed = [];
        foreach ($requested as $rid) {
            if (!isset($roleMap[$rid])) {
                continue;
            }
            if (in_array($rid, $restricted, true)) {
                continue;
            }
            $allowed[] = $rid;
        }
        return $allowed;
    }

    private function requireAccountApprovalAccess(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403, 'You do not have permission to view this page.');
        }
        $roles = $auth->getUserRoles((int)$user['id']);
        $normalized = array_map([$this, 'normalizeRoleName'], $roles);

        $allowed = ['administrator', 'super-admin', 'pastor', 'secretary', 'grant_user_access'];
        foreach ($allowed as $allowedRole) {
            if (in_array($allowedRole, $normalized, true)) {
                return;
            }
        }
        $this->abort(403, 'You do not have permission to view this page.');
    }

    private function normalizeRoleName(string $name): string
    {
        $name = strtolower($name);
        $name = preg_replace('/[^a-z0-9]+/', '_', $name);
        return trim($name, '_');
    }
}
