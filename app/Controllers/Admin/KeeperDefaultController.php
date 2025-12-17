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
use App\Services\KeeperService;

/**
 * Controller for KeeperDefaultController.
 */
class KeeperDefaultController extends Controller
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
        $this->requireKeeperManager();
        $this->keepers = new KeeperService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->view('admin/keepers/defaults', [
            'positions' => $this->keepers->defaultPositions(),
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Default Keeper Assignments',
            'isAdminPage' => true,
        ]);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->validateCsrfToken();
        try {
            $this->keepers->addDefaultPosition($this->request->input());
            $this->redirect('/admin/keepers/defaults?success=1');
        } catch (\Throwable $e) {
            $this->redirect('/admin/keepers/defaults?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle update.
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        $this->validateCsrfToken();
        try {
            $this->keepers->updateDefaultPosition($id, $this->request->input());
            $this->redirect('/admin/keepers/defaults?success=1');
        } catch (\Throwable $e) {
            $this->redirect('/admin/keepers/defaults?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle destroy.
     * @param int $id
     * @return void
     */
    public function destroy(int $id): void
    {
        $this->validateCsrfToken();
        $this->keepers->deleteDefaultPosition($id);
        $this->redirect('/admin/keepers/defaults?success=1');
    }

    private function requireKeeperManager(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor', 'secretary'])) {
            $this->abort(403, 'You do not have permission to manage default assignments.');
        }
    }
}

