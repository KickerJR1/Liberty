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
use App\Services\AclSync;
use App\Support\AccessLevel;
use Exception;
use PDO;

/**
 * Controller for DeveloperController.
 */
class DeveloperController extends BaseController
{
    private PDO $pdo;
    private AclSync $sync;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->sync = new AclSync($this->pdo);
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requirePermission('admin/developer_reset', AccessLevel::DELETE);

        $error = '';
        $success = '';

        if ($this->request->isPost() && $this->request->input('confirm_reset')) {
            try {
                $this->runReset();
                $success = "Developer reset completed successfully. Admin user recreated (user1 / Password1234!).";
            } catch (Exception $e) {
                $error = 'Reset failed: ' . $e->getMessage();
            }
        }

        $this->view('admin/developer/reset', [
            'error' => $error,
            'success' => $success,
        ], [
            'title' => 'Developer Reset Tool',
        ]);
    }

    private function runReset(): void
    {
        $this->pdo->beginTransaction();
        try {
            $tables = ['users', 'roles', 'user_roles', 'acl', 'menu'];
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($tables as $table) {
                $this->pdo->exec("TRUNCATE TABLE {$table}");
            }
            $this->pdo->exec('SET FOREIGN_KEY_CHECKS=1');

            $roles = ['Administrator', 'Elevated Pastor', 'Pastor', 'Secretary', 'Teacher', 'Finance', 'Youth', 'Leadership', 'Guest'];
            $stmt = $this->pdo->prepare("INSERT INTO roles (name) VALUES (:name)");
            foreach ($roles as $role) {
                $stmt->execute(['name' => $role]);
            }

            $hash = password_hash('Password1234!', PASSWORD_DEFAULT);
            $this->pdo->prepare("INSERT INTO users (username, email, password_hash, fName, lName, created_at)
                       VALUES ('user1', 'admin@example.com', :ph, 'Admin', 'User', NOW())")
                ->execute(['ph' => $hash]);

            $adminId = (int)$this->pdo->lastInsertId();
            $roleId = (int)$this->pdo->query("SELECT id FROM roles WHERE name='Administrator'")->fetchColumn();
            $this->pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)")
                ->execute(['uid' => $adminId, 'rid' => $roleId]);

            $this->pdo->exec("
                INSERT INTO menu (title, link, icon, sort_order, visible) VALUES
                ('Home', '/', 'bi-house', 1, 1),
                ('Admin Tools', NULL, 'bi-gear', 2, 1),
                ('Banner Manager', 'admin/banners', 'bi-image', 3, 1),
                ('Menu Manager', 'admin/menu', 'bi-list', 4, 1),
                ('Role Manager', 'admin/roles', 'bi-shield-lock', 5, 1),
                ('User Directory', 'admin/users', 'bi-people', 6, 1),
                ('User Manager', 'admin/user-manager', 'bi-person-gear', 7, 1),
                ('Reset Password', 'admin/password-reset', 'bi-key', 8, 1),
                ('Developer Reset', 'admin/developer-reset', 'bi-exclamation-triangle', 9, 1),
                ('Admin Logs', 'admin/logs', 'bi-clipboard-data', 10, 1)
            ");

            $this->pdo->commit();
            $this->sync->sync();

            $this->logger->log('System', 'Developer reset executed. Roles, users, ACL, and menu rebuilt.');
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
