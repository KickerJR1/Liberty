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
use App\Services\MissionaryService;
use App\Services\MissionaryLetterService;

/**
 * Controller for MissionaryController.
 */
class MissionaryController extends Controller
{
    private MissionaryService $missionaries;
    private MissionaryLetterService $letters;

    /**
     * Handle __construct.
     * @param \App\Core\App $app
     * @return mixed
     */
    public function __construct(\App\Core\App $app)
    {
        parent::__construct($app);
        $this->missionaries = new MissionaryService($app->pdo(), $app->auth());
        $this->letters = new MissionaryLetterService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $auth = $this->app->auth();
        $records = $this->missionaries->all(true);
        $canManage = $this->canManage();
        $canSeeDetails = $auth->isAuthenticated();
        $isGuestRole = $auth->isAuthenticated() && $auth->hasRole((int)$auth->currentUser()['id'], 'Guest');

        $letters = [];
        if (!$isGuestRole) {
            foreach ($records as $missionary) {
                $letters[(int)$missionary['id']] = $this->letters->listForMissionary((int)$missionary['id']);
            }
        }

        $this->setPageEditor([
            'mode' => 'public',
            'editRoute' => '/admin/missionaries',
            'resource' => '/admin/missionaries',
            'label' => 'Manage Missionaries',
        ]);

        $this->view('missionaries/index', [
            'missionaries' => $records,
            'canManage' => $canManage,
            'canSeeDetails' => $canSeeDetails,
            'letters' => $letters,
            'hideLetters' => $isGuestRole,
        ], [
            'title' => 'Missionaries',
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
