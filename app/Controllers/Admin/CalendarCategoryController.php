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

use App\Services\CalendarService;

/**
 * Controller for CalendarCategoryController.
 */
class CalendarCategoryController extends BaseController
{
    private CalendarService $calendar;

    /**
     * Handle __construct.
     * @param \App\Core\App $app
     * @return mixed
     */
    public function __construct(\App\Core\App $app)
    {
        parent::__construct($app);
        $this->calendar = new CalendarService($app->pdo(), $app->auth());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requireCategoryManager();

        $categories = $this->calendar->categories(false);
        $editId = (int)$this->request->query('edit', 0);
        $editing = $editId ? $this->calendar->categoryById($editId) : null;
        $success = $this->request->query('success') ? 'Category saved.' : null;
        $error = $this->request->query('error') ? (string)$this->request->query('error') : null;

        $this->view('admin/calendar/categories', [
            'categories' => $categories,
            'editing' => $editing,
            'error' => $error,
            'success' => $success,
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Calendar Categories',
        ]);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->requireCategoryManager();
        $this->validateCsrfToken();

        try {
            $id = $this->calendar->saveCategory($this->request->all());
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Created calendar category #{$id}");
            $this->redirect('/admin/calendar/categories?success=1');
        } catch (\Throwable $e) {
            $this->redirect('/admin/calendar/categories?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle update.
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        $this->requireCategoryManager();
        $this->validateCsrfToken();

        try {
            $this->calendar->saveCategory($this->request->all(), $id);
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated calendar category #{$id}");
            $this->redirect('/admin/calendar/categories?success=1');
        } catch (\Throwable $e) {
            $this->redirect('/admin/calendar/categories?error=' . urlencode($e->getMessage()) . '&edit=' . $id);
        }
    }

    /**
     * Handle destroy.
     * @param int $id
     * @return void
     */
    public function destroy(int $id): void
    {
        $this->requireCategoryManager();
        $this->validateCsrfToken();

        $this->calendar->deleteCategory($id);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Deleted calendar category #{$id}");
        $this->redirect('/admin/calendar/categories?success=1');
    }

    private function requireCategoryManager(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403, 'Administrator access required.');
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!in_array('administrator', $roles, true) && !in_array('calendar_admin', $roles, true)) {
            $this->abort(403, 'Administrator access required.');
        }
    }
}
