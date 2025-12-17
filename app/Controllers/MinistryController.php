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
use App\Services\MinistryEventService;
use App\Services\MinistryService;

/**
 * Controller for MinistryController.
 */
class MinistryController extends Controller
{
    private MinistryService $ministries;
    private MinistryEventService $events;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->ministries = new MinistryService($app->pdo());
        $this->events = new MinistryEventService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $records = $this->ministries->listAll(true);
        $eventMap = $this->events->upcomingEventsByMinistry(array_column($records, 'id'));

        $this->view('ministries/index', [
            'ministries' => $records,
            'events' => $eventMap,
            'canManage' => $this->canManage(),
            'showLeaderNames' => $this->shouldShowLeaderNames(),
        ], [
            'title' => 'Ministries',
        ]);
    }

    private function canManage(): bool
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            return false;
        }

        $user = $auth->currentUser();
        if (!$user) {
            return false;
        }

        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        return count(array_intersect($roles, ['administrator', 'pastor', 'secretary'])) > 0;
    }

    private function shouldShowLeaderNames(): bool
    {
        $auth = $this->app->auth();
        if ($auth->isAuthenticated()) {
            return true;
        }
        return (bool)$this->app->settings()->get('ministries_show_leaders_public', true);
    }
}
