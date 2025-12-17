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
use App\Services\CountryService;

/**
 * Controller for CountryController.
 */
class CountryController extends BaseController
{
    private CountryService $countries;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->countries = new CountryService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requireCountryManager();
        $countries = $this->countries->all();
        $continents = $this->countries->continents();
        $editing = null;

        $id = (int)($this->request->query('id') ?? 0);
        if ($id > 0) {
            $editing = $this->countries->find($id);
        }

        $this->view('admin/countries/index', [
            'countries' => $countries,
            'editing' => $editing,
            'continents' => $continents,
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Manage Countries',
        ]);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->requireCountryManager();
        $this->validateCsrfToken();

        try {
            $this->countries->create($this->request->all(), $this->request->file('flag_file'));
            $this->redirect('/admin/countries?success=1');
        } catch (\Throwable $e) {
            $this->redirect('/admin/countries?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle update.
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        $this->requireCountryManager();
        $this->validateCsrfToken();

        try {
            $this->countries->update($id, $this->request->all(), $this->request->file('flag_file'));
            $this->redirect('/admin/countries?id=' . $id . '&success=1');
        } catch (\Throwable $e) {
            $this->redirect('/admin/countries?id=' . $id . '&error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle destroy.
     * @param int $id
     * @return void
     */
    public function destroy(int $id): void
    {
        $this->requireCountryManager();
        $this->validateCsrfToken();

        try {
            $this->countries->delete($id);
            $this->redirect('/admin/countries?success=1');
        } catch (\Throwable $e) {
            $this->redirect('/admin/countries?error=' . urlencode($e->getMessage()));
        }
    }

    private function requireCountryManager(): void
    {
        $user = $this->app->auth()->currentUser();
        if (!$user) {
            $this->abort(403);
        }
        $auth = $this->app->auth();
        $allowed = ['administrator', 'super-admin', 'elevated_role'];
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        foreach ($roles as $role) {
            if (in_array($role, $allowed, true)) {
                return;
            }
        }
        $this->abort(403, 'You do not have permission to manage countries.');
    }
}
