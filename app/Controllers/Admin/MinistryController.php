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
use App\Services\MinistryEventService;
use App\Services\MinistryService;

/**
 * Controller for MinistryController.
 */
class MinistryController extends BaseController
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
        $this->ensureCanManage();
        $tab = $this->resolveTab($this->request->query('tab', 'ministries'));
        $this->renderPage(null, $tab);
    }

    /**
     * Handle edit.
     * @param int $id
     * @return void
     */
    public function edit(int $id): void
    {
        $this->ensureCanManage();
        $record = $this->ministries->find($id);
        if (!$record) {
            $this->abort(404, 'Ministry not found.');
        }
        $tab = $this->resolveTab($this->request->query('tab', 'ministries'));
        $this->renderPage($record, $tab);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->ensureCanManage();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        $user = $this->app->auth()->currentUser();
        $userId = (int)($user['id'] ?? 0);

        try {
            $payload = array_merge($this->request->input(), [
                'is_active' => $this->request->input('is_active', 0),
            ]);
            $payload['logo_path'] = $this->handleMinistryLogoUpload('logo') ?: null;
            $this->ministries->create($payload, $userId);
            $this->logger->log($user['username'] ?? 'system', 'Created a ministry entry.');
            $this->flash('admin_ministries_success', 'Ministry added.');
        } catch (\Throwable $e) {
            $this->flash('admin_ministries_error', $e->getMessage());
        }

        $this->redirect('/admin/ministries');
    }

    /**
     * Handle update.
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        $this->ensureCanManage();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        $user = $this->app->auth()->currentUser();
        $userId = (int)($user['id'] ?? 0);

        try {
            $current = $this->ministries->find($id);
            if (!$current) {
                throw new \RuntimeException('Ministry not found.');
            }
            $payload = array_merge($this->request->input(), [
                'is_active' => $this->request->input('is_active', 0),
            ]);
            $logoPath = $this->handleMinistryLogoUpload('logo', $current['logo_path'] ?? null);
            if ((int)$this->request->input('remove_logo', 0) === 1) {
                $logoPath = null;
            }
            $payload['logo_path'] = $logoPath;
            $this->ministries->update($id, $payload, $userId);
            $this->logger->log($user['username'] ?? 'system', 'Updated a ministry entry.');
            $this->flash('admin_ministries_success', 'Ministry updated.');
        } catch (\Throwable $e) {
            $this->flash('admin_ministries_error', $e->getMessage());
            $this->redirect('/admin/ministries/' . $id . '/edit');
            return;
        }

        $this->redirect('/admin/ministries');
    }

    /**
     * Handle destroy.
     * @param int $id
     * @return void
     */
    public function destroy(int $id): void
    {
        $this->ensureCanManage();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        $user = $this->app->auth()->currentUser();
        $userId = (int)($user['id'] ?? 0);

        try {
            $this->ministries->delete($id, $userId);
            $this->logger->log($user['username'] ?? 'system', 'Deleted a ministry entry.');
            $this->flash('admin_ministries_success', 'Ministry deleted.');
        } catch (\Throwable $e) {
            $this->flash('admin_ministries_error', $e->getMessage());
        }

        $this->redirect('/admin/ministries');
    }

    /**
    * Handle reorder.
    * @return void
    */
    public function reorder(): void
    {
        $this->ensureCanManage();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();
        $ids = $this->request->input('order', []);
        if (!is_array($ids)) {
            $ids = [];
        }
        try {
            $this->ministries->reorder($ids);
            $this->flash('admin_ministries_success', 'Ministry order updated.');
            $this->redirect('/admin/ministries');
        } catch (\Throwable $e) {
            $this->flash('admin_ministries_error', 'Unable to reorder ministries: ' . $e->getMessage());
            $this->redirect('/admin/ministries');
        }
    }

    /**
     * Handle editEvent.
     * @param int $id
     * @return void
     */
    public function editEvent(int $id): void
    {
        $this->ensureCanManage();
        $event = $this->events->find($id);
        if (!$event) {
            $this->abort(404, 'Event not found.');
        }
        $this->renderPage(null, 'events', $event);
    }

    /**
     * Handle storeEvent.
     * @return void
     */
    public function storeEvent(): void
    {
        $this->ensureCanManage();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        $user = $this->app->auth()->currentUser();
        $userId = (int)($user['id'] ?? 0);

        try {
            $imagePath = $this->handleEventImageUpload('event_image');
            $payload = array_merge($this->request->input(), [
                'is_hidden' => $this->request->input('is_hidden', 0),
                'image_path' => $imagePath,
            ]);
            $this->events->create($payload, $userId);
            $this->logger->log($user['username'] ?? 'system', 'Created a ministry event.');
            $this->flash('admin_ministries_success', 'Event added.');
        } catch (\Throwable $e) {
            $this->flash('admin_ministries_error', $e->getMessage());
        }

        $this->redirect('/admin/ministries?tab=events');
    }

    /**
     * Handle updateEvent.
     * @param int $id
     * @return void
     */
    public function updateEvent(int $id): void
    {
        $this->ensureCanManage();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        $user = $this->app->auth()->currentUser();
        $userId = (int)($user['id'] ?? 0);

        try {
            $current = $this->events->find($id);
            if (!$current) {
                throw new \RuntimeException('Event not found.');
            }
            $imagePath = $this->handleEventImageUpload('event_image', $current['image_path'] ?? null);
            $payload = array_merge($this->request->input(), [
                'is_hidden' => $this->request->input('is_hidden', 0),
                'image_path' => $imagePath,
            ]);
            $this->events->update($id, $payload, $userId);
            $this->logger->log($user['username'] ?? 'system', 'Updated a ministry event.');
            $this->flash('admin_ministries_success', 'Event updated.');
        } catch (\Throwable $e) {
            $this->flash('admin_ministries_error', $e->getMessage());
            $this->redirect('/admin/ministries/events/' . $id . '/edit');
            return;
        }

        $this->redirect('/admin/ministries?tab=events');
    }

    /**
     * Handle destroyEvent.
     * @param int $id
     * @return void
     */
    public function destroyEvent(int $id): void
    {
        $this->ensureCanManage();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        $user = $this->app->auth()->currentUser();
        $userId = (int)($user['id'] ?? 0);

        try {
            $this->events->delete($id, $userId);
            $this->logger->log($user['username'] ?? 'system', 'Deleted a ministry event.');
            $this->flash('admin_ministries_success', 'Event deleted.');
        } catch (\Throwable $e) {
            $this->flash('admin_ministries_error', $e->getMessage());
        }

        $this->redirect('/admin/ministries?tab=events');
    }

    /**
     * Handle toggleEventVisibility.
     * @param int $id
     * @return void
     */
    public function toggleEventVisibility(int $id): void
    {
        $this->ensureCanManage();
        if (!$this->request->isPost()) {
            $this->abort(405, 'Unsupported method.');
        }
        $this->validateCsrfToken();

        $user = $this->app->auth()->currentUser();
        $userId = (int)($user['id'] ?? 0);
        $hidden = (bool)$this->request->input('hide', true);

        try {
            $this->events->setHidden($id, $hidden, $userId);
            $label = $hidden ? 'hidden' : 'made visible';
            $this->logger->log($user['username'] ?? 'system', 'Toggled ministry event visibility (' . $label . ').');
            $this->flash('admin_ministries_success', 'Event ' . ($hidden ? 'hidden.' : 'revealed.'));
        } catch (\Throwable $e) {
            $this->flash('admin_ministries_error', $e->getMessage());
        }

        $this->redirect('/admin/ministries?tab=events');
    }

    private function renderPage(?array $editing = null, string $tab = 'ministries', ?array $eventEditing = null): void
    {
        $this->events->autoHidePastEvents();

        $success = $this->pullFlash('admin_ministries_success');
        $error = $this->pullFlash('admin_ministries_error');

        $this->view('admin/ministries/index', [
            'ministries' => $this->ministries->listAll(false),
            'editing' => $editing,
            'eventEditing' => $eventEditing,
            'visibleEvents' => $this->events->visibleEvents(),
            'hiddenEvents' => $this->events->hiddenEvents(),
            'success' => $success,
            'error' => $error,
            'activeTab' => $tab,
        ], [
            'title' => 'Ministries',
        ]);
    }

    private function resolveTab(?string $tab): string
    {
        $tab = strtolower((string)$tab);
        return in_array($tab, ['events', 'ministries'], true) ? $tab : 'ministries';
    }

    private function handleEventImageUpload(string $field, ?string $currentPath = null): ?string
    {
        $file = $this->request->file($field);
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $currentPath;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Unable to upload event image.');
        }

        $tmpName = $file['tmp_name'] ?? null;
        if (!$tmpName || !is_uploaded_file($tmpName)) {
            throw new \RuntimeException('Invalid image upload.');
        }

        $mime = null;
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($tmpName) ?: null;
        }
        if (!$mime && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $tmpName) : null;
            if ($finfo) {
                finfo_close($finfo);
            }
        }
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if ($mime && !in_array($mime, $allowed, true)) {
            throw new \RuntimeException('Unsupported image type.');
        }

        $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if ($extension === '') {
            $extension = match ($mime) {
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
                default => 'jpg',
            };
        }

        $uploadDir = base_path('public/uploads/ministries');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = uniqid('ministry_event_', true) . '.' . $extension;
        $target = rtrim($uploadDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmpName, $target)) {
            throw new \RuntimeException('Failed to save uploaded image.');
        }

        return '/uploads/ministries/' . $filename;
    }

    private function handleMinistryLogoUpload(string $field, ?string $currentPath = null): ?string
    {
        $file = $this->request->file($field);
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return $currentPath;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Unable to upload ministry logo.');
        }

        $tmpName = $file['tmp_name'] ?? null;
        if (!$tmpName || !is_uploaded_file($tmpName)) {
            throw new \RuntimeException('Invalid logo upload.');
        }

        $mime = null;
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($tmpName) ?: null;
        }
        if (!$mime && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $tmpName) : null;
            if ($finfo) {
                finfo_close($finfo);
            }
        }

        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if ($mime && !in_array($mime, $allowed, true)) {
            throw new \RuntimeException('Unsupported logo type.');
        }

        $extension = strtolower(pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        if ($extension === '') {
            $extension = match ($mime) {
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
                default => 'jpg',
            };
        }

        $uploadDir = base_path('public/uploads/ministries/logos');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = uniqid('ministry_logo_', true) . '.' . $extension;
        $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($tmpName, $target)) {
            throw new \RuntimeException('Failed to save logo.');
        }

        return '/uploads/ministries/logos/' . $filename;
    }

    private function ensureCanManage(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403, 'You do not have permission to manage ministries.');
        }

        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor', 'secretary'])) {
            $this->abort(403, 'You do not have permission to manage ministries.');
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
