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

/**
 * Controller for PasswordController.
 */
class PasswordController extends BaseController
{
    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requirePermission('admin.reset_password');

        $error = null;
        $success = null;
        $pdo = $this->app->pdo();

        if ($this->request->isPost()) {
            $userId = (int)$this->request->input('user_id');
            $newPass = trim((string)$this->request->input('new_password', ''));
            $confirmPass = trim((string)$this->request->input('confirm_password', ''));

            if ($newPass === '' || $confirmPass === '') {
                $error = 'Please enter both password fields.';
            } elseif ($newPass !== $confirmPass) {
                $error = 'Passwords do not match.';
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password_hash = :h WHERE id = :id");
                $stmt->execute(['h' => $hash, 'id' => $userId]);
                $success = 'Password updated successfully!';
            }
        }

        $users = $pdo->query("SELECT id, username FROM users ORDER BY username")->fetchAll(\PDO::FETCH_ASSOC);

        $this->view('admin/password/reset', [
            'users' => $users,
            'error' => $error,
            'success' => $success,
        ], [
            'title' => 'Reset User Password',
        ]);
    }
}
