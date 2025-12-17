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
use App\Services\CaptchaService;
use App\Services\FormNotificationService;
use App\Services\FormRenderer;
use App\Services\FormService;
use App\Services\FormValidator;
use PDO;

/**
 * Controller for FormRenderController.
 */
class FormRenderController extends Controller
{
    private FormService $forms;
    private FormRenderer $renderer;
    private FormValidator $validator;
    private FormNotificationService $notifier;
    private CaptchaService $captcha;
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
        $this->renderer = new FormRenderer();
        $this->validator = new FormValidator();
        $this->notifier = new FormNotificationService($this->pdo, $app->settings()->mailConfig());
        $this->captcha = new CaptchaService();
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $user = $this->app->auth()->currentUser();
        $formRows = $this->forms->listVisible($user['id'] ?? null);

        $this->view('forms/public/list', [
            'forms' => $formRows,
            'canManageForms' => $this->canManageForm(),
        ], [
            'title' => 'Forms',
        ]);
    }

    /**
     * Handle show.
     * @param string $slug
     * @return void
     */
    public function show(string $slug): void
    {
        $definition = $this->forms->getBySlug($slug);
        if (!$definition) {
            $this->abort(404, 'Form not found.');
        }

        $form = $definition['form'];
        if (($form['status'] ?? 'draft') !== 'published' && !$this->canManageForm()) {
            $this->abort(404, 'Form not found.');
        }
        $this->assertViewPermission($definition);

        $captchaHtml = '';
        if (!empty($form['is_public']) && !empty($form['captcha_enabled'])) {
            $captchaHtml = $this->captcha->renderWidget((int)$form['id']);
        }

        $this->view('forms/public/show', [
            'form' => $form,
            'pages' => $definition['pages'],
            'fields' => $definition['fields'],
            'rendered' => $this->renderer->render($definition['pages'], [], [], !empty($form['multi_page'])),
            'validation' => $this->renderer->clientValidationConfig($definition['fields']),
            'old' => [],
            'errors' => [],
            'captcha' => $captchaHtml,
            'pages' => $definition['pages'],
        ], [
            'title' => $form['name'] ?? 'Form',
        ]);
    }

    /**
     * Handle submit.
     * @param string $slug
     * @return void
     */
    public function submit(string $slug): void
    {
        $definition = $this->forms->getBySlug($slug);
        if (!$definition) {
            $this->abort(404, 'Form not found.');
        }
        $form = $definition['form'];
        if (($form['status'] ?? 'draft') !== 'published' && !$this->canManageForm()) {
            $this->abort(404, 'Form not found.');
        }
        $this->assertSubmitPermission($definition);

        $input = $this->request->input();
        $errors = [];

        if (!empty($form['is_public']) && !empty($form['captcha_enabled'])) {
            if (!$this->captcha->validate((int)$form['id'], $input)) {
                $errors['captcha_answer'][] = 'Captcha validation failed.';
            }
        }

        $result = $this->validator->validate($definition['fields'], $input);
        if (!empty($errors)) {
            $result['errors'] = array_merge_recursive($result['errors'], $errors);
            $result['valid'] = false;
        }

        if (!$result['valid']) {
            $captchaHtml = '';
            if (!empty($form['is_public']) && !empty($form['captcha_enabled'])) {
                $captchaHtml = $this->captcha->renderWidget((int)$form['id']);
            }

            $this->view('forms/public/show', [
                'form' => $form,
                'pages' => $definition['pages'],
                'fields' => $definition['fields'],
                'rendered' => $this->renderer->render($definition['pages'], $result['values'], $result['errors']),
                'validation' => $this->renderer->clientValidationConfig($definition['fields']),
                'old' => $result['values'],
                'errors' => $result['errors'],
                'captcha' => $captchaHtml,
            ], [
                'title' => $form['name'] ?? 'Form',
            ]);
            return;
        }

        $user = $this->app->auth()->currentUser();
        $submission = $this->forms->saveSubmission(
            (int)$form['id'],
            $result['values'],
            $user['id'] ?? null,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null
        );

        $submissionData = [
            'id' => $submission['id'] ?? null,
            'uuid' => $submission['uuid'] ?? null,
            'submitted_at' => date('Y-m-d H:i:s'),
        ];
        $this->notifier->send($form, $definition['notifications'], $submissionData, $result['values'], $definition['fields']);

        $this->view('forms/public/thankyou', [
            'form' => $form,
        ], [
            'title' => 'Thank you',
        ]);
    }

    private function assertViewPermission(array $definition): void
    {
        $form = $definition['form'];
        if (!empty($form['is_public'])) {
            return;
        }

        $user = $this->app->auth()->currentUser();
        if (!$user) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        if ($this->userHasPermission($definition, 'view', (int)$user['id'])) {
            return;
        }

        $this->abort(403, 'You do not have permission to view this form.');
    }

    private function assertSubmitPermission(array $definition): void
    {
        $form = $definition['form'];
        if (!empty($form['is_public'])) {
            return;
        }

        $user = $this->app->auth()->currentUser();
        if (!$user) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        if ($this->userHasPermission($definition, 'submit', (int)$user['id'])) {
            return;
        }

        $this->abort(403, 'You do not have permission to submit this form.');
    }

    private function userHasPermission(array $definition, string $permission, int $userId): bool
    {
        $acl = $definition['acl'] ?? [];
        $roleIds = $this->userRoleIds($userId);

        $requiredPerms = [$permission];
        if ($permission === 'view') {
            // Viewing should be allowed if the user can submit or manage.
            $requiredPerms = ['view', 'submit', 'manage'];
        } elseif ($permission === 'submit') {
            // Submit is also allowed for managers.
            $requiredPerms[] = 'manage';
        }

        $matches = array_filter($acl, static function ($entry) use ($requiredPerms, $roleIds) {
            return in_array($entry['permission'], $requiredPerms, true) && in_array((int)$entry['role_id'], $roleIds, true);
        });

        if (!empty($matches)) {
            return true;
        }

        // If ACL is empty, default to allowing authenticated managers.
        $user = $this->app->auth()->currentUser();
        if ($user && $this->canManageForm()) {
            return true;
        }

        return false;
    }

    private function userRoleIds(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT role_id FROM user_roles WHERE user_id = :uid
        ");
        $stmt->execute(['uid' => $userId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
    }

    private function canManageForm(): bool
    {
        $user = $this->app->auth()->currentUser();
        if (!$user) {
            return false;
        }
        foreach (['Super-Admin', 'Administrator', 'Forms_Admin', 'Elevated_Role'] as $role) {
            if ($this->app->auth()->hasRole((int)$user['id'], $role)) {
                return true;
            }
        }
        return false;
    }
}
