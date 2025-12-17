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
use App\Services\UpdateService;

/**
 * Controller for UpdatesController.
 */
class UpdatesController extends Controller
{
    private UpdateService $updates;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->updates = new UpdateService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        $updates = $this->updates->latest(25);

        $this->view('updates/index', [
            'updates' => $updates,
        ], [
            'title' => 'Updates',
        ]);
    }

    /**
     * Mark an update as acknowledged for the current user.
     */
    public function acknowledge(int $id): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }

        $user = $auth->currentUser();
        try {
            $this->updates->acknowledge((int)$user['id'], (int)$id);
            $this->json(['status' => 'ok']);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to acknowledge update'], 500);
        }
    }

    /**
     * Acknowledge all updates for the current user.
     */
    public function acknowledgeAll(): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }

        $user = $auth->currentUser();
        try {
            $this->updates->acknowledgeAll((int)$user['id']);
            $this->json(['status' => 'ok']);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to acknowledge updates'], 500);
        }
    }
}
