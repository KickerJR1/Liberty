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
use App\Core\Controller;
use App\Services\AdminLogger;
use App\Support\AccessLevel;

abstract class BaseController extends Controller
{
    protected AdminLogger $logger;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->logger = new AdminLogger($app->pdo());
        $this->ensureAuthenticated();
    }

    protected function ensureAuthenticated(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }
    }

    protected function requireRole(string $role = 'Administrator'): void
    {
        $user = $this->app->auth()->currentUser();
        if (!$user || !$this->app->auth()->hasRole($user['id'], $role)) {
            $this->abort(403, 'You do not have permission to access this page.');
        }
    }

    protected function requirePermission(string $resource, int $requiredLevel = AccessLevel::READ): void
    {
        if (!$this->app->auth()->canAccess($resource, $requiredLevel)) {
            $this->abort(403, 'You do not have permission to access this page.');
        }
    }
}
