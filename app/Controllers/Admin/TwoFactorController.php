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
use App\Support\AccessLevel;
use PDO;

/**
 * Controller for TwoFactorController.
 */
class TwoFactorController extends BaseController
{
    protected PDO $pdo;
    protected AdminLogger $logger;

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
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $required = $this->request->isPost() ? AccessLevel::MODIFY : AccessLevel::READ;
        $this->requirePermission('admin/two-factor', $required);

        $settings = $this->app->settings();
        $mode = strtolower((string)$settings->get('two_factor_mode', 'off'));
        $message = null;
        $error = null;

        if ($this->request->isPost()) {
            $action = $this->request->input('action');
            if ($action === 'update_mode') {
                $value = strtolower($this->request->input('mode', 'off'));
                if (!in_array($value, ['off', 'optional', 'required'], true)) {
                    $error = 'Invalid mode selected.';
                } else {
                    $settings->set('two_factor_mode', $value);
                    $mode = $value;
                    $message = 'Two-factor mode updated.';
                    $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Set 2FA mode to {$value}");
                }
            } elseif ($action === 'toggle_user') {
                $userId = (int)$this->request->input('user_id');
                $require = (int)$this->request->input('require') === 1 ? 1 : 0;
                $stmt = $this->pdo->prepare("UPDATE users SET two_factor_required = :req WHERE id = :id");
                $stmt->execute(['req' => $require, 'id' => $userId]);
                $message = 'User requirement updated.';
                $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated 2FA requirement for user #{$userId} to {$require}");
            } elseif ($action === 'reset_user') {
                $userId = (int)$this->request->input('user_id');
                $this->pdo->prepare("
                    UPDATE users
                    SET two_factor_secret = NULL,
                        two_factor_enabled = 0
                    WHERE id = :id
                ")->execute(['id' => $userId]);
                $message = 'User 2FA reset.';
                $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Reset 2FA for user #{$userId}");
            }
        }

        $users = $this->pdo->query("
            SELECT id, username, email, two_factor_enabled, two_factor_required, two_factor_secret
            FROM users
            ORDER BY username
        ")->fetchAll(PDO::FETCH_ASSOC);

        $this->view('admin/twofactor/index', [
            'mode' => $mode,
            'users' => $users,
            'message' => $message,
            'error' => $error,
        ], [
            'title' => 'Two-Factor Administration',
        ]);
    }
}
