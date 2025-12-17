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

use App\Core\Controller;
use App\Services\UpdateService;

/**
 * Controller for SessionController.
 */
class SessionController extends Controller
{
    protected array $csrfExemptRoutes = ['/session/extend'];

    /**
     * Handle extend.
     * @return void
     */
    public function extend(): void
    {
        $this->logExtendDebug([
            'stage' => 'entry',
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? '',
        ]);
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->logExtendDebug(['stage' => 'unauthenticated']);
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }

        $token = $this->resolveRequestCsrfToken();
        $sessionToken = $_SESSION['_csrf_token'] ?? null;
        if (!$token || !$sessionToken || !hash_equals($sessionToken, $token)) {
            $this->logExtendDebug([
                'reason' => 'csrf_mismatch',
                'token_present' => (bool)$token,
                'session_token_present' => (bool)$sessionToken,
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            ]);
            $this->json(['error' => 'CSRF validation failed'], 419);
            return;
        }

        $auth->refreshSessionActivity();
        $enabled = $auth->isSessionTimeoutEnabled();
        $timeoutSeconds = $auth->sessionTimeoutSeconds();

        $this->logExtendDebug([
            'stage' => 'success',
            'timeout_seconds' => $timeoutSeconds,
        ]);

        $this->json([
            'status' => 'ok',
            'timeout_enabled' => $enabled,
            'timeout_seconds' => $enabled ? $timeoutSeconds : null,
            'expires_at' => $enabled ? time() + $timeoutSeconds : null,
        ]);
    }

    private function logExtendDebug(array $data): void
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . json_encode($data);
        @file_put_contents(base_path('var/session_extend_debug.log'), $line . PHP_EOL, FILE_APPEND);
    }

    private function resolveRequestCsrfToken(): ?string
    {
        $token = $this->request->input('_token') ?? ($_POST['_token'] ?? null);
        if (!$token && !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            $token = $_SERVER['HTTP_X_CSRF_TOKEN'];
        }
        if (!$token && isset($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) {
            $payload = json_decode($this->request->rawBody(), true);
            if (is_array($payload) && isset($payload['_token'])) {
                $token = $payload['_token'];
            }
        }
        return is_string($token) ? $token : null;
    }

    /**
     * Handle updatesVisibility.
     * @return void
     */
    public function updatesVisibility(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $hidden = (int)$this->request->input('hidden', 1) === 1;
        $_SESSION['hide_updates'] = $hidden ? 1 : 0;

        $this->json([
            'status' => 'ok',
            'hidden' => $hidden,
        ]);
    }

    /**
     * Handle quickStatsVisibility.
     * @return void
     */
    public function quickStatsVisibility(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $hidden = (int)$this->request->input('hidden', 1) === 1;
        $_SESSION['hide_quick_stats'] = $hidden ? 1 : 0;

        $this->json([
            'status' => 'ok',
            'hidden' => $hidden,
        ]);
    }

    /**
     * Handle updatesCount.
     * @return void
     */
    public function updatesCount(): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->json(['count' => 0]);
            return;
        }

        try {
            $service = new UpdateService($this->app->pdo());
            $count = $service->recentCount(24);
        } catch (\Throwable $e) {
            $count = 0;
        }

        $this->json(['count' => $count]);
    }
}
