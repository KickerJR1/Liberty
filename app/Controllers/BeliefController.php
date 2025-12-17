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

use App\Core\Controller;
use App\Services\BeliefService;

/**
 * Controller for BeliefController.
 */
class BeliefController extends Controller
{
    private BeliefService $beliefs;

    /**
     * Handle __construct.
     * @param \App\Core\App $app
     * @return mixed
     */
    public function __construct(\App\Core\App $app)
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
        $records = $this->beliefs->all(true);
        $canManage = $this->canManage();

        $this->setPageEditor([
            'mode' => 'public',
            'editRoute' => '/admin/beliefs',
            'resource' => '/admin/beliefs',
            'label' => 'Edit Beliefs',
        ]);

        $this->view('beliefs/index', [
            'beliefs' => $records,
            'canManage' => $canManage,
        ], [
            'title' => 'Our Beliefs',
        ]);
    }

    private function canManage(): bool
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            return false;
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$auth->currentUser()['id']));
        return array_intersect($roles, ['administrator', 'pastor', 'secretary']) !== [];
    }
}
