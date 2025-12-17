<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for App.
 */
namespace App\Core;

use App\Services\BannerService;
use App\Services\NavigationService;
use App\Services\SettingsService;
use App\Services\ErrorLogger;
use App\Services\AuditLogger;
use PDO;
use App\Core\Config;
use App\Services\UserPreferenceService;

class App
{
    private Router $router;
    private Request $request;
    private PDO $pdo;
    private Auth $auth;
    private ?NavigationService $navigation = null;
    private ?BannerService $banners = null;
    private SettingsService $settings;
    private \App\Services\NotificationService $notifications;
    private ErrorLogger $errorLogger;
    private ErrorHandler $errorHandler;
    private AuditLogger $auditLogger;
    private ?array $roleStyles = null;
    private ?UserPreferenceService $userPreferences = null;

    public function __construct()
    {
        $this->startSession();
        $this->request = new Request();
        $this->router = new Router($this);
        $this->pdo = Database::connection();
        $this->settings = new SettingsService($this->pdo);
        $this->notifications = new \App\Services\NotificationService($this->pdo);
        $this->auth = new Auth($this->pdo, $this->settings);
        $this->errorLogger = new ErrorLogger($this->pdo, $this->auth, $this->request);
        $this->errorHandler = new ErrorHandler($this, $this->errorLogger);
        $this->errorHandler->register();
        $this->auditLogger = new AuditLogger($this->pdo, $this->request, $this->auth);
    }

    public function run(): void
    {
        $this->enforceHttps();
        if ($this->shouldShowMaintenance()) {
            $this->renderMaintenancePage();
            return;
        }
        $this->auditLogger->log();
        $this->router->dispatch($this->request->method(), $this->request->uri());
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function request(): Request
    {
        return $this->request;
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function auth(): Auth
    {
        return $this->auth;
    }

    public function settings(): SettingsService
    {
        return $this->settings;
    }

    public function notifications(): \App\Services\NotificationService
    {
        return $this->notifications;
    }

    public function navigation(): NavigationService
    {
        if (!$this->navigation) {
            $this->navigation = new NavigationService($this->pdo, $this->auth, $this->settings);
        }

        return $this->navigation;
    }

    public function banners(): BannerService
    {
        if (!$this->banners) {
            $this->banners = new BannerService($this->pdo);
        }

        return $this->banners;
    }

    public function resolve(string $class): object
    {
        return new $class($this);
    }

    public function errorLogger(): ErrorLogger
    {
        return $this->errorLogger;
    }

    public function errorHandler(): ErrorHandler
    {
        return $this->errorHandler;
    }

    public function roleStyles(): array
    {
        if ($this->roleStyles !== null) {
            return $this->roleStyles;
        }

        try {
            $stmt = $this->pdo->query("SELECT name, badge_bg_color, badge_text_color FROM roles");
            $styles = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $key = strtolower($row['name']);
                $styles[$key] = [
                    'bg' => $row['badge_bg_color'] ?? '#0D6EFD',
                    'text' => $row['badge_text_color'] ?? '#FFFFFF',
                ];
            }
            $this->roleStyles = $styles;
        } catch (\Throwable $e) {
            $this->roleStyles = [];
        }

        return $this->roleStyles;
    }

    public function userPreferences(): UserPreferenceService
    {
        if ($this->userPreferences === null) {
            $this->userPreferences = new UserPreferenceService($this->pdo);
        }
        return $this->userPreferences;
    }

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function enforceHttps(): void
    {
        if (Config::get('app.env', 'production') !== 'production') {
            return;
        }

        $shouldEnforce = (bool)$this->settings->get('enforce_https_in_production', true);
        if (!$shouldEnforce) {
            return;
        }

        if ($this->request->isSecure()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
            return;
        }

        $host = $_SERVER['HTTP_HOST'] ?? '';
        if ($host === '') {
            return;
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $target = 'https://' . $host . $uri;
        header('Location: ' . $target, true, 301);
        exit;
    }

    private function shouldShowMaintenance(): bool
    {
        $enabled = (bool)$this->settings->get('maintenance_enabled', false);
        if (!$enabled) {
            return false;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $allowedRaw = (string)$this->settings->get('maintenance_allowed_ips', '');
        $allowed = array_filter(array_map('trim', preg_split('/[,\s]+/', $allowedRaw)));
        if ($ip && in_array($ip, $allowed, true)) {
            return false;
        }

        $uri = $this->request->uri();
        // Allow static assets to load even in maintenance mode.
        if (preg_match('#^/(assets|uploads)/#', $uri)) {
            return false;
        }

        // Allow maintenance page itself.
        if (str_starts_with($uri, '/maintenance')) {
            return false;
        }

        return true;
    }

    private function renderMaintenancePage(): void
    {
        http_response_code(503);
        $image = '/assets/images/Other/Rest.png';
        include view_path('maintenance.php');
        exit;
    }
}
