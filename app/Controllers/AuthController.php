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

use App\Core\Auth as AuthCore;
use App\Core\Controller;

/**
 * Controller for AuthController.
 */
class AuthController extends Controller
{
    /**
     * Handle login.
     * @return void
     */
    public function login(): void
    {
        $auth = $this->app->auth();
        $settings = $this->app->settings();
        $passwordLoginEnabled = (bool)$settings->get('enable_password_login', true);
        $timeoutMessage = '';
        if (!empty($_COOKIE['session_notice']) && $_COOKIE['session_notice'] === 'session_expired') {
            $timeoutMessage = 'Your session has timed out due to no activity. Please log back in to visit the site.';
            if (!headers_sent()) {
                setcookie('session_notice', '', [
                    'expires' => time() - 3600,
                    'path' => '/',
                    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
        }
        if ($auth->isAuthenticated() && !$this->request->isPost()) {
            $this->redirect('/profile');
        }

        $error = null;
        $redirectParam = $this->request->input('redirect', $this->request->query('redirect', '/'));

        if ($this->request->isPost()) {
            $username = trim($this->request->input('username', ''));
            $password = $this->request->input('password', '');
            $redirectTo = $this->request->input('redirect', $redirectParam) ?: '/';

            if (!$passwordLoginEnabled) {
                $error = 'Username and password login is currently disabled.';
            } else {
                $result = $auth->login($username, $password);
                if ($result === AuthCore::LOGIN_SUCCESS) {
                    $this->redirect($redirectTo);
                } elseif ($result === AuthCore::LOGIN_2FA_VERIFY) {
                    $_SESSION['2fa_redirect'] = $redirectTo;
                    $this->redirect('/two-factor/verify');
                } elseif ($result === AuthCore::LOGIN_2FA_SETUP) {
                    $_SESSION['2fa_redirect'] = $redirectTo;
                    $this->redirect('/two-factor/setup');
                } elseif ($result === AuthCore::LOGIN_PENDING) {
                    $error = 'Your account request is pending approval. You will be notified once an administrator approves it.';
                } elseif ($result === AuthCore::LOGIN_RATE_LIMITED) {
                    $error = 'Too many failed attempts. Please wait a few minutes before trying again.';
                } else {
                    $error = 'Invalid username or password.';
                }
            }
        }

        $this->view('auth/login', [
            'error' => $error,
            'redirect' => $redirectParam,
            'passwordLoginEnabled' => $passwordLoginEnabled,
            'timeoutMessage' => $timeoutMessage,
        ], [
            'title' => 'Login',
        ]);
    }

    /**
     * Handle logout.
     * @return void
     */
    public function logout(): void
    {
        $reason = strtolower((string)$this->request->query('reason', 'logout'));
        if ($reason !== 'session_expired') {
            $reason = 'logout';
        }

        $this->app->auth()->logout($reason);

        if ($reason === 'session_expired') {
            $this->redirect('/login?timeout=1');
        }

        $this->redirect('/');
    }
}
