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
use App\Services\AboutSectionService;

/**
 * Controller for AboutController.
 */
class AboutController extends BaseController
{
    private AboutSectionService $sections;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->sections = new AboutSectionService($app->pdo(), $app->auth());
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
            'returnRoute' => '/about',
            'label' => 'Back to About Page',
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
        $record = $this->sections->find($id);
        if (!$record) {
            $this->abort(404, 'Section not found.');
        }
        $this->setPageEditor([
            'mode' => 'admin',
            'returnRoute' => '/about',
            'label' => 'Back to About Page',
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
            $this->sections->create($this->request->all());
            $this->flash('about_success', 'Section added.');
        } catch (\Throwable $e) {
            $this->flash('about_error', $e->getMessage());
        }
        $this->redirect('/admin/about');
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
            $this->sections->update($id, $this->request->all());
            $this->flash('about_success', 'Section updated.');
        } catch (\Throwable $e) {
            $this->flash('about_error', $e->getMessage());
        }
        $this->redirect('/admin/about');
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
        $this->sections->delete($id);
        $this->flash('about_success', 'Section removed.');
        $this->redirect('/admin/about');
    }

    private function renderPage(?array $editing = null): void
    {
        $this->view('admin/about/index', [
            'sections' => $this->sections->all(false),
            'editing' => $editing,
            'success' => $this->pullFlash('about_success'),
            'error' => $this->pullFlash('about_error'),
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Manage About Page',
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
            $this->abort(403, 'You do not have permission to manage this page.');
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
