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
use App\Services\AnalyticsService;

/**
 * Controller for AnalyticsController.
 */
class AnalyticsController extends BaseController
{
    private AnalyticsService $analytics;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->analytics = new AnalyticsService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requireAnalyticsRole();

        $system = $this->analytics->systemOverview();
        $access = $this->analytics->userAccess(30);
        $peak = $this->analytics->peakLoad(168);

        $this->setPageEditor([
            'mode' => 'admin',
            'returnRoute' => '/admin',
            'label' => 'Back to Dashboard',
        ]);

        $this->view('admin/analytics/index', [
            'system' => $system,
            'access' => $access,
            'peak' => $peak,
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Analytics',
        ]);
    }

    private function requireAnalyticsRole(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403);
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor'])) {
            $this->abort(403, 'You do not have permission to view analytics.');
        }
    }
}

