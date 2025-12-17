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
use App\Services\BeliefService;

/**
 * Controller for BeliefController.
 */
class BeliefController extends BaseController
{
    private BeliefService $beliefs;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->beliefs = new BeliefService($app->pdo(), $app->auth());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requireEditor();
        $this->setPageEditor([
            'mode' => 'admin',
            'returnRoute' => '/beliefs',
            'label' => 'Back to Beliefs',
        ]);
        $this->renderPage();
    }

    /**
     * Handle edit.
     * @param int $id
     * @return void
     */
    public function edit(int $id): void
    {
        $this->requireEditor();
        $record = $this->beliefs->find($id);
        if (!$record) {
            $this->abort(404, 'Belief not found.');
        }
        $this->setPageEditor([
            'mode' => 'admin',
            'returnRoute' => '/beliefs',
            'label' => 'Back to Beliefs',
        ]);
        $this->renderPage($record);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->requireEditor();
        $this->validateCsrfToken();
        try {
            $this->beliefs->create($this->request->all());
            $this->flash('beliefs_success', 'Belief added.');
        } catch (\Throwable $e) {
            $this->flash('beliefs_error', $e->getMessage());
        }
        $this->redirect('/admin/beliefs');
    }

    /**
     * Handle update.
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        $this->requireEditor();
        $this->validateCsrfToken();
        try {
            $this->beliefs->update($id, $this->request->all());
            $this->flash('beliefs_success', 'Belief updated.');
        } catch (\Throwable $e) {
            $this->flash('beliefs_error', $e->getMessage());
        }
        $this->redirect('/admin/beliefs');
    }

    /**
     * Handle destroy.
     * @param int $id
     * @return void
     */
    public function destroy(int $id): void
    {
        $this->requireEditor();
        $this->validateCsrfToken();
        $this->beliefs->delete($id);
        $this->flash('beliefs_success', 'Belief removed.');
        $this->redirect('/admin/beliefs');
    }

    private function renderPage(?array $editing = null): void
    {
        $this->view('admin/beliefs/index', [
            'beliefs' => $this->beliefs->all(false),
            'editing' => $editing,
            'success' => $this->pullFlash('beliefs_success'),
            'error' => $this->pullFlash('beliefs_error'),
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Manage Beliefs',
        ]);
    }

    private function requireEditor(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403);
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor', 'secretary'])) {
            $this->abort(403, 'You do not have permission to manage beliefs.');
        }
    }

    private function flash(string $key, ?string $message): void
    {
        if ($message === null) {
            unset($_SESSION[$key]);
            return;
        }
        $_SESSION[$key] = $message;
    }

    private function pullFlash(string $key): ?string
    {
        if (!isset($_SESSION[$key])) {
            return null;
        }
        $message = $_SESSION[$key];
        unset($_SESSION[$key]);
        return $message;
    }
}
