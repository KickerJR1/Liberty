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
use App\Services\PasswordPolicyService;
use App\Support\AccessLevel;

/**
 * Controller for PasswordPolicyController.
 */
class PasswordPolicyController extends BaseController
{
    private PasswordPolicyService $policy;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->policy = new PasswordPolicyService($app->settings());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $required = $this->request->isPost() ? AccessLevel::MODIFY : AccessLevel::READ;
        $this->requirePermission('admin/password-policy', $required);

        $error = '';
        $success = '';

        if ($this->request->isPost()) {
            try {
                $this->policy->savePolicy($this->request->input('policy', []));
                $success = 'Password policy updated successfully.';
            } catch (\Throwable $e) {
                $error = 'Unable to save policy: ' . $e->getMessage();
            }
        }

        $this->view('admin/password_policy/index', [
            'policy' => $this->policy->getPolicy(),
            'error' => $error,
            'success' => $success,
        ], [
            'title' => 'Password Policy',
        ]);
    }
}
