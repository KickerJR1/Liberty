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
use App\Services\KeeperService;

/**
 * Controller for KeeperController.
 */
class KeeperController extends Controller
{
    private KeeperService $keepers;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->keepers = new KeeperService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requireAuthenticated();

        $current = $this->keepers->currentAndFuture();
        $historical = $this->keepers->historical();
        $canManageDefaults = $this->canManage();

        $this->view('keepers/index', [
            'currentWeeks' => $current,
            'historicalWeeks' => $historical,
            'canManage' => $this->canManage(),
            'canManageDefaults' => $canManageDefaults,
        ], [
            'title' => 'Keepers of the House',
        ]);
    }

    /**
     * Handle storeWeek.
     * @return void
     */
    public function storeWeek(): void
    {
        $this->requireManager();
        $this->validateCsrfToken();

        try {
            $this->keepers->createWeek($this->request->input());
            $this->redirect('/keepers?success=week');
        } catch (\Throwable $e) {
            $this->redirect('/keepers?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle updateWeek.
     * @param int $id
     * @return void
     */
    public function updateWeek(int $id): void
    {
        $this->requireManager();
        $this->validateCsrfToken();
        try {
            $this->keepers->updateWeek($id, $this->request->input());
        } catch (\Throwable $e) {
            $this->redirect('/keepers?error=' . urlencode($e->getMessage()));
            return;
        }
        $this->redirect('/keepers?success=week');
    }

    /**
     * Handle deleteWeek.
     * @param int $id
     * @return void
     */
    public function deleteWeek(int $id): void
    {
        $this->requireManager();
        $this->validateCsrfToken();
        $this->keepers->deleteWeek($id);
        $this->redirect('/keepers?success=week');
    }

    /**
     * Handle storeAssignment.
     * @return void
     */
    public function storeAssignment(): void
    {
        $this->requireManager();
        $this->validateCsrfToken();
        try {
            $this->keepers->addAssignment($this->request->input());
        } catch (\Throwable $e) {
            $this->redirect('/keepers?error=' . urlencode($e->getMessage()));
            return;
        }
        $this->redirect('/keepers?success=assignment');
    }

    /**
     * Handle updateAssignment.
     * @param int $id
     * @return void
     */
    public function updateAssignment(int $id): void
    {
        $this->requireManager();
        $this->validateCsrfToken();
        try {
            $this->keepers->updateAssignment($id, $this->request->input());
        } catch (\Throwable $e) {
            $this->redirect('/keepers?error=' . urlencode($e->getMessage()));
            return;
        }
        $this->redirect('/keepers?success=assignment');
    }

    /**
     * Handle deleteAssignment.
     * @param int $id
     * @return void
     */
    public function deleteAssignment(int $id): void
    {
        $this->requireManager();
        $this->validateCsrfToken();
        $this->keepers->deleteAssignment($id);
        $this->redirect('/keepers?success=assignment');
    }

    private function requireAuthenticated(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }
    }

    private function requireManager(): void
    {
        $this->requireAuthenticated();
        if (!$this->canManage()) {
            $this->abort(403, 'You do not have permission to manage Keepers of the House.');
        }
    }

    private function canManage(): bool
    {
        $user = $this->app->auth()->currentUser();
        if (!$user) {
            return false;
        }
        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)$user['id']));
        return array_intersect($roles, ['administrator', 'pastor', 'secretary', 'elevated_role']) !== [];
    }

    /**
     * Handle duplicateWeek.
     * @param int $id
     * @return void
     */
    public function duplicateWeek(int $id): void
    {
        $this->requireManager();
        $this->validateCsrfToken();
        $start = trim((string)$this->request->input('week_start_date', ''));
        $end = trim((string)$this->request->input('week_end_date', ''));
        if ($start === '') {
            $this->redirect('/keepers?error=' . urlencode('Select a new date before duplicating.'));
            return;
        }
        try {
            $this->keepers->duplicateWeek($id, $start, $end ?: null);
            $this->redirect('/keepers?success=week');
        } catch (\Throwable $e) {
            $this->redirect('/keepers?error=' . urlencode($e->getMessage()));
        }
    }
}
