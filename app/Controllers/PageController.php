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

/**
 * Controller for PageController.
 */
class PageController extends Controller
{
    /**
     * Handle show.
     * @param string $slug
     * @return void
     */
    public function show(string $slug): void
    {
        $slug = strtolower($slug);
        if ($slug === 'home') {
            $this->redirect('/');
        }
        $reserved = ['login', 'logout', 'profile', 'admin', 'pages', 'assets', 'css', 'js'];
        if (in_array($slug, $reserved, true)) {
            $this->abort(404, 'Page not found.');
        }

        if (!preg_match('/^[a-z0-9_-]+$/', $slug)) {
            $this->abort(404, 'Page not found.');
        }

        $viewFile = view_path('pages' . DIRECTORY_SEPARATOR . $slug . '.php');
        if (!file_exists($viewFile)) {
            $this->abort(404, 'Page not found.');
        }

        $adminEditRoute = '/admin/pages/' . $slug . '/edit';
        $this->setPageEditor([
            'mode' => 'public',
            'editRoute' => $adminEditRoute,
            'resource' => $adminEditRoute,
            'label' => 'Edit Page',
        ]);

        $this->view('pages/' . $slug, [], [
            'title' => ucwords(str_replace('-', ' ', $slug)),
        ]);
    }
}
