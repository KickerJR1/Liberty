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
use App\Services\FormService;
use App\Support\AccessLevel;
use PDO;

/**
 * Controller for FormBuilderController.
 */
class FormBuilderController extends BaseController
{
    private FormService $forms;
    private PDO $pdo;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->forms = new FormService($this->pdo);
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requirePermission('admin/forms', AccessLevel::READ);
        $forms = $this->forms->listForms();

        $this->view('forms/index', [
            'forms' => $forms,
        ], [
            'title' => 'Forms',
        ]);
    }

    /**
     * Handle create.
     * @return void
     */
    public function create(): void
    {
        $this->requirePermission('admin/forms', AccessLevel::MODIFY);
        $roles = $this->roleOptions();
        $this->view('forms/builder', [
            'mode' => 'create',
            'form' => ['status' => 'draft', 'is_public' => 0, 'require_login' => 1],
            'pages' => [],
            'fields' => [],
            'acl' => [],
            'notifications' => [],
            'roles' => $roles,
        ], [
            'title' => 'Create Form',
        ]);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->requirePermission('admin/forms', AccessLevel::MODIFY);
        $definition = $this->parseDefinition();
        $user = $this->app->auth()->currentUser();
        $definition['form']['created_by'] = $user['id'] ?? null;
        $definition['form']['updated_by'] = $user['id'] ?? null;

        $formId = $this->forms->create($definition);
        $this->redirect('/admin/forms/' . $formId . '/edit?created=1');
    }

    /**
     * Handle edit.
     * @param int $id
     * @return void
     */
    public function edit(int $id): void
    {
        $this->requirePermission('admin/forms', AccessLevel::MODIFY);
        $definition = $this->forms->get($id);
        if (!$definition) {
            $this->abort(404, 'Form not found');
        }

        $roles = $this->roleOptions();
        $this->view('forms/builder', [
            'mode' => 'edit',
            'form' => $definition['form'],
            'pages' => $definition['pages'],
            'fields' => $definition['fields'],
            'acl' => $definition['acl'],
            'notifications' => $definition['notifications'],
            'roles' => $roles,
            'success' => $this->request->query('saved') ? 'Form saved.' : '',
        ], [
            'title' => 'Edit Form',
        ]);
    }

    /**
     * Handle update.
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        $this->requirePermission('admin/forms', AccessLevel::MODIFY);
        $definition = $this->parseDefinition();
        $user = $this->app->auth()->currentUser();
        $definition['form']['updated_by'] = $user['id'] ?? null;

        $this->forms->update($id, $definition);
        $this->redirect('/admin/forms/' . $id . '/edit?saved=1');
    }

    /**
     * Handle cloneForm.
     * @param int $id
     * @return void
     */
    public function cloneForm(int $id): void
    {
        $this->requirePermission('admin/forms', AccessLevel::MODIFY);
        $user = $this->app->auth()->currentUser();
        $newId = $this->forms->cloneForm($id, (int)($user['id'] ?? 0));
        $this->redirect('/admin/forms/' . $newId . '/edit?cloned=1');
    }

    /**
     * Handle archive.
     * @param int $id
     * @return void
     */
    public function archive(int $id): void
    {
        $this->requirePermission('admin/forms', AccessLevel::DELETE);
        $user = $this->app->auth()->currentUser();
        $this->forms->archive($id, (int)($user['id'] ?? 0));
        $this->redirect('/admin/forms?archived=1');
    }

    private function parseDefinition(): array
    {
        $definitionJson = $this->request->input('definition_json', '');
        $definition = json_decode($definitionJson, true);
        if (!is_array($definition)) {
            $definition = [];
        }

        $formData = $definition['form'] ?? [];
        $formData['name'] = $formData['name'] ?? $this->request->input('name', '');
        $formData['slug'] = $formData['slug'] ?? $this->request->input('slug', '');
        $formData['description'] = $formData['description'] ?? $this->request->input('description', '');
        $formData['status'] = $formData['status'] ?? $this->request->input('status', 'draft');
        $formData['is_public'] = $formData['is_public'] ?? (int)$this->request->input('is_public', 0);
        $formData['require_login'] = $formData['require_login'] ?? (int)$this->request->input('require_login', 0);
        $formData['captcha_enabled'] = $formData['captcha_enabled'] ?? (int)$this->request->input('captcha_enabled', 0);
        $formData['multi_page'] = $formData['multi_page'] ?? (int)$this->request->input('multi_page', 0);
        $formData['theme'] = $formData['theme'] ?? $this->request->input('theme', null);
        $formData['custom_css'] = $formData['custom_css'] ?? $this->request->input('custom_css', null);

        $definition['form'] = $formData;
        $definition['pages'] = $definition['pages'] ?? [];
        $definition['fields'] = $definition['fields'] ?? [];

        if (empty($definition['acl'])) {
            $definition['acl'] = $this->parseAcl();
        }

        if (empty($definition['notifications'])) {
            $definition['notifications'] = $this->parseNotifications();
        }

        return $definition;
    }

    private function parseAcl(): array
    {
        $result = [];
        $rolePermissions = $this->request->input('acl', []);
        foreach ($rolePermissions as $roleId => $perms) {
            foreach ((array)$perms as $perm) {
                $result[] = [
                    'role_id' => (int)$roleId,
                    'permission' => $perm,
                ];
            }
        }
        return $result;
    }

    private function parseNotifications(): array
    {
        $notifications = [];
        $emails = (array)$this->request->input('notification_email', []);
        $subjects = (array)$this->request->input('notification_subject', []);
        $bodies = (array)$this->request->input('notification_body', []);

        foreach ($subjects as $idx => $subject) {
            $subject = trim((string)$subject);
            if ($subject === '') {
                continue;
            }
            $notifications[] = [
                'recipient_email' => $emails[$idx] ?? null,
                'subject_template' => $subject,
                'body_template' => $bodies[$idx] ?? '',
                'is_active' => 1,
            ];
        }

        return $notifications;
    }

    private function roleOptions(): array
    {
        $stmt = $this->pdo->query("SELECT id, name FROM roles ORDER BY name");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
