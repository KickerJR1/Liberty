<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Services\TwoFactorService;
use PDO;

/**
 * Controller for TwoFactorController.
 */
class TwoFactorController extends Controller
{
    private TwoFactorService $service;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->service = new TwoFactorService();
    }

    /**
     * Handle setup.
     * @return void
     */
    public function setup(): void
    {
        $auth = $this->app->auth();
        $user = $this->resolveTargetUser();
        if (!$user) {
            $this->redirect('/login');
        }

        $mode = strtolower((string)$this->app->settings()->get('two_factor_mode', 'off'));
        $isRequired = (int)($user['two_factor_required'] ?? 0) === 1 || $mode === 'required';
        $pendingSecretKey = 'two_factor_secret_' . $user['id'];
        $pendingSecret = $_SESSION[$pendingSecretKey] ?? null;

        if (!$pendingSecret && empty($user['two_factor_secret'])) {
            $pendingSecret = $this->service->generateSecret();
            $_SESSION[$pendingSecretKey] = $pendingSecret;
        }

        $qrUrl = null;
        if ($pendingSecret) {
            $identifier = $user['email'] ?? $user['username'];
            $qrUrl = $this->service->qrCodeUrl($identifier, $pendingSecret);
        }

        $error = null;
        $success = null;

        if ($this->request->isPost()) {
            if ($this->request->input('action') === 'disable' && !$isRequired) {
                $this->disableTwoFactor($user['id']);
                $success = 'Two-factor authentication disabled.';
                unset($_SESSION[$pendingSecretKey]);
                $user = $this->reloadUser($user['id']);
            } elseif ($this->request->input('action') === 'enable' && $pendingSecret) {
                $code = $this->request->input('code');
                if ($this->service->verify($pendingSecret, $code)) {
                    $this->enableTwoFactor($user['id'], $pendingSecret);
                    unset($_SESSION[$pendingSecretKey]);
                    $success = 'Two-factor authentication enabled successfully.';
                    $user = $this->reloadUser($user['id']);
                    if (isset($_SESSION['pending_2fa_user'])) {
                        $auth->completePendingTwoFactorLogin();
                        $redirect = $_SESSION['2fa_redirect'] ?? '/';
                        unset($_SESSION['2fa_redirect']);
                        $this->redirect($redirect);
                    }
                } else {
                    $error = 'Invalid verification code. Please try again.';
                }
            }
        }

        $this->view('twofactor/setup', [
            'user' => $user,
            'qrUrl' => $qrUrl,
            'pendingSecret' => $pendingSecret,
            'error' => $error,
            'success' => $success,
            'isRequired' => $isRequired,
            'mode' => $mode,
            'isAuthenticated' => $auth->isAuthenticated(),
        ], [
            'title' => 'Two-Factor Setup',
        ]);
    }

    /**
     * Handle verify.
     * @return void
     */
    public function verify(): void
    {
        $pendingId = $_SESSION['pending_2fa_user'] ?? null;
        if (!$pendingId) {
            $this->redirect('/login');
        }

        $user = $this->reloadUser((int)$pendingId);
        if (!$user || empty($user['two_factor_secret'])) {
            $this->redirect('/two-factor/setup');
        }

        $error = null;
        if ($this->request->isPost()) {
            $code = $this->request->input('code', '');
            if ($this->service->verify($user['two_factor_secret'], $code)) {
                $this->app->auth()->completePendingTwoFactorLogin();
                $redirect = $_SESSION['2fa_redirect'] ?? '/';
                unset($_SESSION['2fa_redirect']);
                $this->redirect($redirect);
            } else {
                $error = 'Invalid authentication code. Please try again.';
            }
        }

        $this->view('twofactor/verify', [
            'error' => $error,
            'user' => $user,
        ], [
            'title' => 'Two-Factor Verification',
        ]);
    }

    private function resolveTargetUser(): ?array
    {
        $auth = $this->app->auth();
        if ($auth->isAuthenticated()) {
            return $auth->currentUser();
        }
        $pendingId = $_SESSION['pending_2fa_user'] ?? null;
        if ($pendingId) {
            return $this->reloadUser((int)$pendingId);
        }
        return null;
    }

    private function reloadUser(int $userId): ?array
    {
        $stmt = $this->app->pdo()->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function enableTwoFactor(int $userId, string $secret): void
    {
        $stmt = $this->app->pdo()->prepare("
            UPDATE users
            SET two_factor_secret = :secret,
                two_factor_enabled = 1
            WHERE id = :id
        ");
        $stmt->execute(['secret' => $secret, 'id' => $userId]);
    }

    private function disableTwoFactor(int $userId): void
    {
        $stmt = $this->app->pdo()->prepare("
            UPDATE users
            SET two_factor_secret = NULL,
                two_factor_enabled = 0
            WHERE id = :id
        ");
        $stmt->execute(['id' => $userId]);
    }
}
