<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for Controller.
 */
namespace App\Core;

use App\Services\UpdateService;
use App\Services\PastorScheduleService;

abstract class Controller
{
    protected App $app;
    protected Request $request;
    private ?array $pageEditor = null;
    protected bool $autoValidateCsrf = true;
    protected array $csrfExemptRoutes = [];

    public function __construct(App $app)
    {
        $this->app = $app;
        $this->request = $app->request();
        $this->enforcePasswordResetRequirement();
        if ($this->autoValidateCsrf) {
            $this->enforcePostCsrfProtection();
        }
    }

    protected function view(string $template, array $data = [], array $layoutData = []): void
    {
        $currentUser = $this->app->auth()->currentUser();
        $siteTitle = (string)$this->app->settings()->get('site_title', Config::get('app.name', 'My PHP Site'));
        $siteFont = (string)$this->app->settings()->get('site_title_font', 'inherit');
        $siteFontSize = (int)$this->app->settings()->get('site_title_size', 20);
        $siteFontColor = (string)$this->app->settings()->get('site_title_color', '#000000');
        $csrfToken = $this->csrfToken();
        $buttonBg = (string)$this->app->settings()->get('site_button_background', '#0d6efd');
        $buttonColor = (string)$this->app->settings()->get('site_button_font_color', '#ffffff');
        $buttonFont = (string)$this->app->settings()->get('site_button_font_family', 'inherit');
        $buttonSize = (int)$this->app->settings()->get('site_button_font_size', 14);
        $defaults = [
            'appName' => $siteTitle,
            'siteTitleFont' => $siteFont,
            'siteTitleFontSize' => $siteFontSize,
            'siteTitleFontColor' => $siteFontColor,
            'environment' => Config::get('app.env', 'production'),
            'settings' => $this->app->settings(),
            'auth' => $this->app->auth(),
            'currentUser' => $currentUser,
            'request' => $this->app->request(),
            'navItems' => $this->app->navigation()->menuTree(),
            'banner' => $this->app->banners()->forPage($this->request->pageKey()),
            'sidebarUpdates' => $this->fetchSidebarUpdates(),
            'sidebarUpdatesRecentCount' => $this->recentUpdatesCount(),
            'updatesDismissed' => !empty($_SESSION['hide_updates'] ?? false),
            'pageEditor' => $this->pageEditor,
            'adminBackgroundColor' => (string)$this->app->settings()->get('admin_background_color', '#f4ebff'),
            'mainBackgroundColor' => (string)$this->app->settings()->get('main_background_color', '#ffffff'),
            'isAdminPage' => $this->isAdminRoute(),
            'pendingAccountRequests' => $this->pendingAccountRequestsCount(),
            'pendingPastorAppointments' => $this->pendingPastorAppointmentsCount(),
            'roleStyles' => $this->app->roleStyles(),
            'csrfToken' => $csrfToken,
            'userAppearance' => $this->userAppearanceSettings($currentUser),
            'siteButtonBackground' => $buttonBg,
            'siteButtonFontColor' => $buttonColor,
            'siteButtonFontFamily' => $buttonFont,
            'siteButtonFontSize' => $buttonSize,
        ];

        if (!array_key_exists('csrfToken', $data)) {
            $data['csrfToken'] = $csrfToken;
        }

        View::render($template, $data, array_merge($defaults, $layoutData));
    }

    protected function setPageEditor(?array $context): void
    {
        if ($context === null) {
            $this->pageEditor = null;
            return;
        }
        $defaults = [
            'mode' => 'public', // public or admin
            'editRoute' => null,
            'resource' => null,
            'returnRoute' => null,
            'label' => null,
        ];
        $this->pageEditor = array_merge($defaults, $context);
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }

    protected function json($payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($payload);
    }

    protected function abort(int $status, string $message = ''): void
    {
        $defaultMessage = $message ?: sprintf('HTTP %d error triggered', $status);
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1] ?? [];
        $method = $trace['function'] ?? '__invoke';
        $class = $trace['class'] ?? static::class;

        try {
            $this->app->errorLogger()->log(
                $status >= 500 ? 'error' : 'warning',
                $defaultMessage,
                [
                    'status_code' => $status,
                    'class_name' => $class,
                    'method_name' => $class . '::' . $method,
                    'function_name' => $method,
                ]
            );
        } catch (\Throwable $ignored) {
            // Avoid bubbling logging failures to the UI.
        }

        http_response_code($status);
        $view = 'errors/' . $status;
        $viewPath = view_path('errors' . DIRECTORY_SEPARATOR . $status . '.php');
        if (!file_exists($viewPath)) {
            $view = 'errors/generic';
        }

        $this->view($view, [
            'status' => $status,
            'message' => $this->friendlyErrorMessage($status),
        ], [
            'title' => "{$status} Error",
        ]);
        exit;
    }

    private function friendlyErrorMessage(int $status): string
    {
        return match ($status) {
            401 => 'Please sign in to continue.',
            403 => 'You do not have permission to access this resource.',
            404 => 'We could not find the page you were looking for.',
            default => 'Something unexpected happened. Please try again shortly.',
        };
    }

    private function fetchSidebarUpdates(): array
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $cached = [];
            return $cached;
        }

        $uri = $this->request->uri();
        if (str_starts_with($uri, '/admin')) {
            $cached = [];
            return $cached;
        }

        try {
            $service = new UpdateService($this->app->pdo());
            $user = $auth->currentUser();
            $cached = $user ? $service->unacknowledgedLatest((int)$user['id'], 5) : [];
        } catch (\Throwable $e) {
            $cached = [];
        }

        return $cached;
    }

    private function recentUpdatesCount(): int
    {
        static $count = null;
        if ($count !== null) {
            return $count;
        }

        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            return $count = 0;
        }

        $uri = $this->request->uri();
        if (str_starts_with($uri, '/admin')) {
            return $count = 0;
        }

        try {
            $service = new UpdateService($this->app->pdo());
            $user = $auth->currentUser();
            $count = $user ? $service->unacknowledgedCount((int)$user['id'], 24) : 0;
        } catch (\Throwable $e) {
            $count = 0;
        }

        return $count;
    }

    private function isAdminRoute(): bool
    {
        $uri = $this->request->uri();
        return str_starts_with($uri, '/admin');
    }

    private function pendingAccountRequestsCount(): int
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            return $cached = 0;
        }

        $user = $auth->currentUser();
        if (!$user) {
            return $cached = 0;
        }

        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        $canSeeAccountRequests = in_array('administrator', $roles, true)
            || in_array('pastor', $roles, true)
            || in_array('secretary', $roles, true)
            || in_array('super-admin', $roles, true)
            || in_array('grant_user_access', $roles, true);
        if (!$canSeeAccountRequests) {
            return $cached = 0;
        }

        try {
            $count = (int)$this->app->pdo()->query('SELECT COUNT(*) FROM users WHERE is_approved = 0')->fetchColumn();
        } catch (\Throwable $e) {
            $count = 0;
        }

        return $cached = $count;
    }

    private function pendingPastorAppointmentsCount(): int
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            return $cached = 0;
        }

        $user = $auth->currentUser();
        if (!$user) {
            return $cached = 0;
        }

        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!in_array('pastor', $roles, true)) {
            return $cached = 0;
        }

        try {
            $service = new PastorScheduleService($this->app->pdo());
            return $cached = $service->pendingCount((int)$user['id']);
        } catch (\Throwable $e) {
            return $cached = 0;
        }
    }

    protected function addCsrfExemptRoute(string $pattern): void
    {
        $this->csrfExemptRoutes[] = $pattern;
    }

    private function enforcePostCsrfProtection(): void
    {
        if (!$this->request->isPost()) {
            return;
        }

        $uri = $this->request->uri();
        foreach ($this->csrfExemptRoutes as $pattern) {
            $regex = '#^' . str_replace('\*', '.*', preg_quote($pattern, '#')) . '$#';
            if (preg_match($regex, $uri)) {
                return;
            }
        }

        $this->validateCsrfToken();
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    protected function validateCsrfToken(): void
    {
        $token = $this->resolveRequestCsrfToken();
        if (!$token || !hash_equals($this->csrfToken(), $token)) {
            $this->abort(419, 'Invalid or missing security token.');
        }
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

    private function userAppearanceSettings(?array $currentUser): array
    {
        if (!$currentUser) {
            return [];
        }

        try {
            $prefs = $this->app->userPreferences()->get((int)$currentUser['id'], 'appearance', []);
        } catch (\Throwable $e) {
            $prefs = [];
        }

        if (!is_array($prefs)) {
            $prefs = [];
        }

        $defaults = [
            'background_color' => null,
            'font_color' => null,
            'font_size' => 16,
            'font_family' => 'inherit',
            'line_height' => 1.5,
            'custom_colors' => false,
            'high_contrast' => false,
            'highlight_links' => false,
            'dyslexic_font' => false,
            'reduce_motion' => false,
            'extra_spacing' => false,
            'show_focus_outline' => false,
        ];

        return array_merge($defaults, $prefs);
    }

    private function enforcePasswordResetRequirement(): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated() || !$auth->mustResetPassword()) {
            return;
        }

        $uri = $this->request->uri();
        $allowed = ['/profile', '/logout'];
        foreach ($allowed as $allowedPath) {
            if (str_starts_with($uri, $allowedPath)) {
                return;
            }
        }

        $this->redirect('/profile?force_reset=1');
    }
}
