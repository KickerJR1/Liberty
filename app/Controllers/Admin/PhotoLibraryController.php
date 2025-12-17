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
use App\Services\PhotoAlbumService;
use App\Services\PhotoCategoryService;
use App\Services\PhotoService;

/**
 * Controller for PhotoLibraryController.
 */
class PhotoLibraryController extends BaseController
{
    private PhotoAlbumService $albums;
    private PhotoCategoryService $categories;
    private PhotoService $photos;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $pdo = $app->pdo();
        $this->albums = new PhotoAlbumService($pdo);
        $this->categories = new PhotoCategoryService($pdo);
        $this->photos = new PhotoService($pdo);
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->ensureCanManage();
        $this->render();
    }

    /**
     * Handle editAlbum.
     * @param int $id
     * @return void
     */
    public function editAlbum(int $id): void
    {
        $this->ensureCanManage();
        $album = $this->albums->find($id);
        if (!$album) {
            $this->abort(404, 'Album not found.');
        }
        $this->render([
            'activeTab' => 'albums',
            'editingAlbum' => $album,
        ]);
    }

    /**
     * Handle editCategory.
     * @param int $id
     * @return void
     */
    public function editCategory(int $id): void
    {
        $this->ensureCanManage();
        $category = $this->categories->find($id);
        if (!$category) {
            $this->abort(404, 'Category not found.');
        }

        $this->render([
            'activeTab' => 'categories',
            'editingCategory' => $category,
        ]);
    }

    /**
     * Handle editPhoto.
     * @param int $id
     * @return void
     */
    public function editPhoto(int $id): void
    {
        $this->ensureCanManage();
        $photo = $this->photos->find($id);
        if (!$photo) {
            $this->abort(404, 'Photo not found.');
        }
        $this->render([
            'activeTab' => 'photos',
            'editingPhoto' => $photo,
        ]);
    }

    /**
     * Handle storeAlbum.
     * @return void
     */
    public function storeAlbum(): void
    {
        $this->ensureCanManage();
        $this->guardPost();

        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);
        try {
            $this->albums->create([
                'title' => $this->request->input('title', ''),
                'description' => $this->request->input('description', ''),
                'is_active' => $this->request->input('is_active', 0),
            ], $userId);
            $this->flash('admin_photo_success', 'Album created.');
        } catch (\Throwable $e) {
            $this->flash('admin_photo_error', $e->getMessage());
        }
        $this->redirect('/admin/photos?tab=albums');
    }

    /**
     * Handle updateAlbum.
     * @param int $id
     * @return void
     */
    public function updateAlbum(int $id): void
    {
        $this->ensureCanManage();
        $this->guardPost();

        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);
        try {
            $this->albums->update($id, [
                'title' => $this->request->input('title', ''),
                'description' => $this->request->input('description', ''),
                'is_active' => $this->request->input('is_active', 0),
            ], $userId);
            $this->flash('admin_photo_success', 'Album updated.');
        } catch (\Throwable $e) {
            $this->flash('admin_photo_error', $e->getMessage());
            $this->redirect('/admin/photos/albums/' . $id . '/edit');
            return;
        }

        $this->redirect('/admin/photos?tab=albums');
    }

    /**
     * Handle deleteAlbum.
     * @param int $id
     * @return void
     */
    public function deleteAlbum(int $id): void
    {
        $this->ensureCanManage();
        $this->guardPost();
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);

        try {
            $this->albums->delete($id, $userId);
            $this->flash('admin_photo_success', 'Album deleted.');
        } catch (\Throwable $e) {
            $this->flash('admin_photo_error', $e->getMessage());
        }
        $this->redirect('/admin/photos?tab=albums');
    }

    /**
     * Handle storeCategory.
     * @return void
     */
    public function storeCategory(): void
    {
        $this->ensureCanManage();
        $this->guardPost();
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);

        try {
            $this->categories->create([
                'name' => $this->request->input('name', ''),
                'description' => $this->request->input('description', ''),
                'color_hex' => $this->request->input('color_hex', '#0d6efd'),
                'sort_order' => $this->request->input('sort_order', 0),
                'is_active' => $this->request->input('is_active', 0),
            ], $userId);
            $this->flash('admin_photo_success', 'Category created.');
        } catch (\Throwable $e) {
            $this->flash('admin_photo_error', $e->getMessage());
        }

        $this->redirect('/admin/photos?tab=categories');
    }

    /**
     * Handle updateCategory.
     * @param int $id
     * @return void
     */
    public function updateCategory(int $id): void
    {
        $this->ensureCanManage();
        $this->guardPost();
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);

        try {
            $this->categories->update($id, [
                'name' => $this->request->input('name', ''),
                'description' => $this->request->input('description', ''),
                'color_hex' => $this->request->input('color_hex', '#0d6efd'),
                'sort_order' => $this->request->input('sort_order', 0),
                'is_active' => $this->request->input('is_active', 0),
            ], $userId);
            $this->flash('admin_photo_success', 'Category updated.');
        } catch (\Throwable $e) {
            $this->flash('admin_photo_error', $e->getMessage());
            $this->redirect('/admin/photos/categories/' . $id . '/edit');
            return;
        }

        $this->redirect('/admin/photos?tab=categories');
    }

    /**
     * Handle deleteCategory.
     * @param int $id
     * @return void
     */
    public function deleteCategory(int $id): void
    {
        $this->ensureCanManage();
        $this->guardPost();
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);

        try {
            $this->categories->delete($id, $userId);
            $this->flash('admin_photo_success', 'Category deleted.');
        } catch (\Throwable $e) {
            $this->flash('admin_photo_error', $e->getMessage());
        }
        $this->redirect('/admin/photos?tab=categories');
    }

    /**
     * Handle storePhoto.
     * @return void
     */
    public function storePhoto(): void
    {
        $this->ensureCanManage();
        $this->guardPost();
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);

        $payload = [
            'album_id' => (int)$this->request->input('album_id', 0),
            'category_id' => (int)$this->request->input('category_id', 0),
            'subject' => $this->request->input('subject', ''),
            'description' => $this->request->input('description', ''),
            'is_active' => $this->request->input('is_active', 0),
        ];

        $uploads = $this->normalizeUploadedFiles('photos');
        if (!$uploads) {
            $this->flash('admin_photo_error', 'Please choose at least one photo to upload.');
            $this->redirect('/admin/photos?tab=photos');
            return;
        }

        $successCount = 0;
        $errors = [];

        foreach ($uploads as $file) {
            try {
                $this->photos->create($payload, $file, $userId, false);
                $successCount++;
            } catch (\Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if ($successCount > 0) {
            $this->flash('admin_photo_success', sprintf(
                'Uploaded %d photo%s successfully.',
                $successCount,
                $successCount === 1 ? '' : 's'
            ));
        }

        if (!empty($errors)) {
            $unique = array_values(array_unique($errors));
            $this->flash('admin_photo_error', implode(' ', array_slice($unique, 0, 3)));
        }

        $this->redirect('/admin/photos?tab=photos');
    }

    /**
     * Handle updatePhoto.
     * @param int $id
     * @return void
     */
    public function updatePhoto(int $id): void
    {
        $this->ensureCanManage();
        $this->guardPost();
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);

        $payload = [
            'album_id' => (int)$this->request->input('album_id', 0),
            'category_id' => (int)$this->request->input('category_id', 0),
            'subject' => $this->request->input('subject', ''),
            'description' => $this->request->input('description', ''),
            'is_active' => $this->request->input('is_active', 0),
        ];
        $file = $this->request->file('photo');

        try {
            $this->photos->update($id, $payload, $file, $userId, false);
            $this->flash('admin_photo_success', 'Photo updated.');
        } catch (\Throwable $e) {
            $this->flash('admin_photo_error', $e->getMessage());
            $this->redirect('/admin/photos/' . $id . '/edit');
            return;
        }

        $this->redirect('/admin/photos?tab=photos');
    }

    /**
     * Handle deletePhoto.
     * @param int $id
     * @return void
     */
    public function deletePhoto(int $id): void
    {
        $this->ensureCanManage();
        $this->guardPost();
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);

        try {
            $this->photos->delete($id, $userId);
            $this->flash('admin_photo_success', 'Photo deleted.');
        } catch (\Throwable $e) {
            $this->flash('admin_photo_error', $e->getMessage());
        }

        $this->redirect('/admin/photos?tab=photos');
    }

    private function render(array $overrides = []): void
    {
        $defaultTab = $this->request->query('tab', 'photos');
        $activeTab = $overrides['activeTab'] ?? $defaultTab;

        $filterAlbum = (int)$this->request->query('filter_album', 0) ?: null;
        $filterCategory = (int)$this->request->query('filter_category', 0) ?: null;
        $filterStatusRaw = $this->request->query('filter_status', '');
        $filterStatus = ($filterStatusRaw === '' || $filterStatusRaw === null) ? '' : (string)$filterStatusRaw;

        $filters = [];
        if ($filterAlbum) {
            $filters['album_id'] = $filterAlbum;
        }
        if ($filterCategory) {
            $filters['category_id'] = $filterCategory;
        }
        if ($filterStatus !== '') {
            $filters['is_active'] = (int)$filterStatus;
        }

        $success = $this->pullFlash('admin_photo_success');
        $error = $this->pullFlash('admin_photo_error');

        $this->view('admin/photos/index', [
            'albums' => $this->albums->listAll(false),
            'categories' => $this->categories->listAll(false),
            'photos' => $this->photos->listForAdmin($filters),
            'filterAlbum' => $filterAlbum,
            'filterCategory' => $filterCategory,
            'filterStatus' => $filterStatus,
            'activeTab' => $activeTab,
            'editingAlbum' => $overrides['editingAlbum'] ?? null,
            'editingCategory' => $overrides['editingCategory'] ?? null,
            'editingPhoto' => $overrides['editingPhoto'] ?? null,
            'success' => $success,
            'error' => $error,
        ], [
            'title' => 'Photo Library Admin',
            'isAdminPage' => true,
        ]);
    }

    private function ensureCanManage(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403, 'You do not have permission to manage the photo library.');
        }

        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor', 'secretary'])) {
            $this->abort(403, 'You do not have permission to manage the photo library.');
        }
    }

    private function guardPost(): void
    {
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();
    }

    private function flash(string $key, ?string $value): void
    {
        if ($value === null) {
            unset($_SESSION[$key]);
            return;
        }
        $_SESSION[$key] = $value;
    }

    private function pullFlash(string $key): ?string
    {
        if (!isset($_SESSION[$key])) {
            return null;
        }
        $value = $_SESSION[$key];
        unset($_SESSION[$key]);
        return is_string($value) ? $value : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizeUploadedFiles(string $field): array
    {
        $file = $this->request->file($field);
        if (!$file) {
            return [];
        }

        if (!is_array($file['name'] ?? null)) {
            return [$file];
        }

        $normalized = [];
        $names = $file['name'];
        $types = $file['type'] ?? [];
        $tmpNames = $file['tmp_name'] ?? [];
        $errors = $file['error'] ?? [];
        $sizes = $file['size'] ?? [];

        foreach ($names as $index => $name) {
            $error = $errors[$index] ?? UPLOAD_ERR_NO_FILE;
            if ($error === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $normalized[] = [
                'name' => $name,
                'type' => $types[$index] ?? null,
                'tmp_name' => $tmpNames[$index] ?? null,
                'error' => $error,
                'size' => $sizes[$index] ?? null,
            ];
        }

        return $normalized;
    }
}
