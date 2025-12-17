<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for ErrorHandler.
 */
namespace App\Core;

use App\Services\ErrorLogger;
use ErrorException;
use Throwable;

class ErrorHandler
{
    private App $app;
    private ErrorLogger $logger;
    private bool $registered = false;

    public function __construct(App $app, ErrorLogger $logger)
    {
        $this->app = $app;
        $this->logger = $logger;
    }

    public function register(): void
    {
        if ($this->registered) {
            return;
        }
        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
        $this->registered = true;
    }

    public function handleError(int $severity, string $message, string $file = '', int $line = 0): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        $this->handleException(new ErrorException($message, 0, $severity, $file, $line));
        return true;
    }

    public function handleException(Throwable $throwable): void
    {
        $status = $this->determineStatusCode($throwable);
        $reference = $this->logger->logThrowable($throwable, [
            'status_code' => $status,
        ]);

        $this->renderFriendlyResponse($status, $reference);
        exit;
    }

    public function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error === null) {
            return;
        }
        $type = (int)$error['type'];
        if ($this->isFatal($type)) {
            $this->handleException(new ErrorException(
                $error['message'],
                0,
                $type,
                $error['file'],
                (int)$error['line']
            ));
        }
    }

    private function determineStatusCode(Throwable $throwable): int
    {
        $code = (int)$throwable->getCode();
        if ($code >= 400 && $code <= 599) {
            return $code;
        }
        return 500;
    }

    private function renderFriendlyResponse(int $status, ?int $reference): void
    {
        http_response_code($status);

        $view = $this->resolveView($status);
        $title = $this->statusTitle($status);
        $data = [
            'status' => $status,
            'title' => $title,
            'referenceCode' => $reference,
        ];

        try {
            $layout = $this->layoutDefaults($title);
            View::render($view, $data, $layout);
        } catch (Throwable $ignored) {
            $message = $this->fallbackMessage($status, $reference);
            echo $message;
        }
    }

    private function resolveView(int $status): string
    {
        if ($status === 401) {
            return 'errors/401';
        }
        if ($status === 403) {
            return 'errors/403';
        }
        if ($status === 404) {
            return 'errors/404';
        }

        return 'errors/500';
    }

    private function statusTitle(int $status): string
    {
        return match ($status) {
            401 => 'Authentication Required',
            403 => 'Access Denied',
            404 => 'Page Not Found',
            default => 'Something Went Wrong',
        };
    }

    private function fallbackMessage(int $status, ?int $reference): string
    {
        $base = $this->statusTitle($status) . '. Please try again later.';
        if ($reference) {
            $base .= ' Reference: #' . $reference;
        }
        return $base;
    }

    private function layoutDefaults(string $title): array
    {
        $settings = $this->app->settings();
        $auth = $this->app->auth();

        $siteTitle = (string)$settings->get('site_title', Config::get('app.name', 'My PHP Site'));
        $siteFont = (string)$settings->get('site_title_font', 'inherit');
        $siteFontSize = (int)$settings->get('site_title_size', 20);
        $siteFontColor = (string)$settings->get('site_title_color', '#000000');

        $navItems = [];
        $banner = null;

        try {
            $navItems = $this->app->navigation()->menuTree();
            $banner = $this->app->banners()->forPage($this->app->request()->pageKey());
        } catch (Throwable $e) {
            $navItems = [];
            $banner = null;
        }

        return [
            'title' => $title,
            'appName' => $siteTitle,
            'siteTitleFont' => $siteFont,
            'siteTitleFontSize' => $siteFontSize,
            'siteTitleFontColor' => $siteFontColor,
            'environment' => Config::get('app.env', 'production'),
            'settings' => $settings,
            'auth' => $auth,
            'currentUser' => $auth->currentUser(),
            'request' => $this->app->request(),
            'navItems' => $navItems,
            'banner' => $banner,
            'sidebarUpdates' => [],
            'csrfToken' => $_SESSION['_csrf_token'] ?? bin2hex(random_bytes(16)),
        ];
    }

    private function isFatal(int $severity): bool
    {
        return in_array($severity, [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true);
    }
}
