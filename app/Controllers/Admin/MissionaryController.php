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
use App\Services\MissionaryService;
use App\Services\CountryService;
use App\Services\MissionaryLetterService;

/**
 * Controller for MissionaryController.
 */
class MissionaryController extends BaseController
{
    private MissionaryService $missionaries;
    private CountryService $countries;
    private MissionaryLetterService $letters;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->missionaries = new MissionaryService($app->pdo(), $app->auth());
        $this->countries = new CountryService($app->pdo());
        $this->letters = new MissionaryLetterService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requireManager();
        $records = $this->missionaries->all(false);

        $this->setPageEditor([
            'mode' => 'admin',
            'returnRoute' => '/missionaries',
            'label' => 'Back to Missionaries',
        ]);

        $this->view('admin/missionaries/index', [
            'missionaries' => $records,
            'editing' => null,
            'csrfToken' => $this->csrfToken(),
            'countries' => $this->countries->all(),
            'letters' => [],
        ], [
            'title' => 'Missionaries',
        ]);
    }

    /**
     * Handle edit.
     * @param int $id
     * @return void
     */
    public function edit(int $id): void
    {
        $this->requireManager();
        $record = $this->missionaries->find($id);
        if (!$record) {
            $this->abort(404, 'Missionary not found.');
        }

        $this->setPageEditor([
            'mode' => 'admin',
            'returnRoute' => '/missionaries',
            'label' => 'Back to Missionaries',
        ]);

        $this->view('admin/missionaries/index', [
            'missionaries' => $this->missionaries->all(false),
            'editing' => $record,
            'csrfToken' => $this->csrfToken(),
            'countries' => $this->countries->all(),
            'letters' => $this->letters->listForMissionary((int)$record['id']),
        ], [
            'title' => 'Edit Missionary',
        ]);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->requireManager();
        $this->validateCsrfToken();

        try {
            $newId = $this->missionaries->create($this->request->all());
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Created missionary record.');
            $this->redirect('/admin/missionaries/' . $newId . '/edit?success=1#missionary-form');
        } catch (\Throwable $e) {
            $this->redirect('/admin/missionaries?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle update.
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        $this->requireManager();
        $this->validateCsrfToken();

        try {
            $this->missionaries->update($id, $this->request->all());
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated missionary record.');
            $this->redirect('/admin/missionaries/' . $id . '/edit?success=1#missionary-form');
        } catch (\Throwable $e) {
            $this->redirect('/admin/missionaries/' . $id . '/edit?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle destroy.
     * @param int $id
     * @return void
     */
    public function destroy(int $id): void
    {
        $this->requireManager();
        $this->validateCsrfToken();
        $this->missionaries->delete($id);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Deleted missionary record.');
        $this->redirect('/admin/missionaries?success=1');
    }

    /**
     * Handle storeLetter.
     * @param int $id
     * @return void
     */
    public function storeLetter(int $id): void
    {
        $this->requireManager();
        $this->validateCsrfToken();

        try {
            $missionary = $this->missionaries->find($id);
            if (!$missionary) {
                throw new \RuntimeException('Missionary not found.');
            }
            $file = $this->request->file('letter');
            if (!$file) {
                throw new \RuntimeException('Please select a file to upload.');
            }
            $this->letters->store(
                $id,
                $file,
                (string)$this->request->input('letter_title', ''),
                $this->app->auth()->currentUser()['id'] ?? null
            );
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Uploaded missionary letter.');
            $this->redirect('/admin/missionaries/' . $id . '/edit?success=1#letters');
        } catch (\Throwable $e) {
            $this->redirect('/admin/missionaries/' . $id . '/edit?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle updateLetter.
     * @param int $missionaryId
     * @param int $letterId
     * @return void
     */
    public function updateLetter(int $missionaryId, int $letterId): void
    {
        $this->requireManager();
        $this->validateCsrfToken();

        try {
            $this->letters->rename($missionaryId, $letterId, (string)$this->request->input('letter_title', ''));
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated missionary letter.');
            $this->redirect('/admin/missionaries/' . $missionaryId . '/edit?success=1#letters');
        } catch (\Throwable $e) {
            $this->redirect('/admin/missionaries/' . $missionaryId . '/edit?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle reorderLetters.
     * @param int $missionaryId
     * @return void
     */
    public function reorderLetters(int $missionaryId): void
    {
        $this->requireManager();
        $this->validateCsrfToken();

        try {
            $order = $this->request->input('order', []);
            if (!is_array($order)) {
                throw new \InvalidArgumentException('Invalid payload.');
            }
            $this->letters->reorder($missionaryId, $order);
            $this->json(['ok' => true]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 400);
        }
    }

    /**
     * Handle deleteLetter.
     * @param int $missionaryId
     * @param int $letterId
     * @return void
     */
    public function deleteLetter(int $missionaryId, int $letterId): void
    {
        $this->requireManager();
        $this->validateCsrfToken();

        try {
            $this->letters->delete($missionaryId, $letterId);
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Deleted missionary letter.');
            $this->redirect('/admin/missionaries/' . $missionaryId . '/edit?success=1#letters');
        } catch (\Throwable $e) {
            $this->redirect('/admin/missionaries/' . $missionaryId . '/edit?error=' . urlencode($e->getMessage()));
        }
    }

    private function requireManager(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403);
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor', 'secretary'])) {
            $this->abort(403, 'You do not have permission to manage missionaries.');
        }
    }
}
