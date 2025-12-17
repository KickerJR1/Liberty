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
use App\Services\AboutSectionService;

/**
 * Controller for AboutController.
 */
class AboutController extends Controller
{
    private AboutSectionService $sections;

    /**
     * Handle __construct.
     * @param \App\Core\App $app
     * @return mixed
     */
    public function __construct(\App\Core\App $app)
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
        $records = $this->sections->all(true);

        $this->setPageEditor([
            'mode' => 'public',
            'editRoute' => '/admin/about',
            'resource' => '/admin/about',
            'label' => 'Edit About Page',
        ]);

        $this->view('about/index', [
            'sections' => $records,
        ], [
            'title' => 'About Us',
        ]);
    }
}
