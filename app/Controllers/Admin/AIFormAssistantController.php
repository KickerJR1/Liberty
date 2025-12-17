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
use App\Services\AIFormService;
use App\Support\AccessLevel;

/**
 * Controller for AIFormAssistantController.
 */
class AIFormAssistantController extends BaseController
{
    private AIFormService $ai;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->ai = new AIFormService();
    }

    /**
     * Handle suggestFields.
     * @return void
     */
    public function suggestFields(): void
    {
        $this->requirePermission('admin/forms/ai/suggest', AccessLevel::SUBMIT);
        $description = (string)$this->request->input('description', '');
        $suggestions = $this->ai->suggest($description);
        $this->json([
            'success' => true,
            'suggestions' => $suggestions,
        ]);
    }

}
