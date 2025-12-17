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
use App\Services\PastorScheduleService;

/**
 * Controller for PastorOfficeHoursController.
 */
class PastorOfficeHoursController extends BaseController
{
    private PastorScheduleService $schedule;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->requirePastorSecretaryOrAdmin();
        $this->schedule = new PastorScheduleService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $pastors = $this->schedule->pastors();
        $selectedId = $this->resolvePastorId($pastors);
        $weekly = $selectedId ? $this->schedule->weeklyHours($selectedId) : [];
        $overrides = $selectedId ? $this->schedule->dateOverrides($selectedId) : [];
        $blockouts = $selectedId ? $this->schedule->blockouts($selectedId) : [];

        $this->view('admin/pastor/office_hours', [
            'pastors' => $pastors,
            'selectedPastorId' => $selectedId,
            'weeklyHours' => $weekly,
            'overrides' => $overrides,
            'blockouts' => $blockouts,
            'error' => '',
            'success' => '',
        ], [
            'title' => 'Pastor Office Hours',
        ]);
    }

    /**
     * Handle saveWeekly.
     * @return void
     */
    public function saveWeekly(): void
    {
        $this->requirePastorSecretaryOrAdmin();
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid method.'], 405);
            return;
        }
        $this->validateCsrfToken();
        $pastorId = (int)$this->request->input('pastor_id', 0);
        if ($pastorId < 1) {
            $this->json(['error' => 'Missing pastor.'], 422);
            return;
        }
        $input = $this->request->input('hours', []);
        $sanitized = [];
        if (is_array($input)) {
            foreach ($input as $day => $slots) {
                $dayInt = (int)$day;
                if ($dayInt < 0 || $dayInt > 6) {
                    continue;
                }
                if (!is_array($slots)) {
                    continue;
                }
                foreach ($slots as $slot) {
                    $start = $slot['start'] ?? '';
                    $end = $slot['end'] ?? '';
                    if ($this->validTime($start) && $this->validTime($end) && $start < $end) {
                        $sanitized[$dayInt][] = [
                            'start_time' => $start,
                            'end_time' => $end,
                        ];
                    }
                }
            }
        }
        $this->schedule->replaceWeeklyHours($pastorId, $sanitized);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated weekly office hours for pastor {$pastorId}.");
        $this->json(['success' => true]);
    }

    /**
     * Handle addOverride.
     * @return void
     */
    public function addOverride(): void
    {
        $this->requirePastorSecretaryOrAdmin();
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid method.'], 405);
            return;
        }
        $this->validateCsrfToken();
        $pastorId = (int)$this->request->input('pastor_id', 0);
        $date = trim((string)$this->request->input('override_date', ''));
        $start = trim((string)$this->request->input('override_start', ''));
        $end = trim((string)$this->request->input('override_end', ''));
        if ($pastorId < 1 || !$this->validDate($date) || !$this->validTime($start) || !$this->validTime($end) || $start >= $end) {
            $this->json(['error' => 'Please provide a valid date and time range.'], 422);
            return;
        }
        $this->schedule->addDateOverride($pastorId, $date, $start, $end);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Added office hours override on {$date} for pastor {$pastorId}.");
        $this->json(['success' => true]);
    }

    /**
     * Handle deleteOverride.
     * @return void
     */
    public function deleteOverride(): void
    {
        $this->requirePastorSecretaryOrAdmin();
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid method.'], 405);
            return;
        }
        $this->validateCsrfToken();
        $pastorId = (int)$this->request->input('pastor_id', 0);
        $id = (int)$this->request->input('override_id', 0);
        if ($pastorId < 1 || $id < 1) {
            $this->json(['error' => 'Missing data.'], 422);
            return;
        }
        $this->schedule->deleteOverride($id, $pastorId);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Deleted office hours override {$id} for pastor {$pastorId}.");
        $this->json(['success' => true]);
    }

    /**
     * Handle addBlockout.
     * @return void
     */
    public function addBlockout(): void
    {
        $this->requirePastorSecretaryOrAdmin();
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid method.'], 405);
            return;
        }
        $this->validateCsrfToken();
        $pastorId = (int)$this->request->input('pastor_id', 0);
        $date = trim((string)$this->request->input('block_date', ''));
        $endDate = trim((string)$this->request->input('block_date_end', ''));
        $reason = trim((string)$this->request->input('block_reason', ''));
        if ($pastorId < 1 || !$this->validDate($date)) {
            $this->json(['error' => 'Please provide a valid blockout date.'], 422);
            return;
        }
        if ($endDate !== '' && !$this->validDate($endDate)) {
            $this->json(['error' => 'Please provide a valid end date.'], 422);
            return;
        }
        if ($endDate !== '' && $endDate < $date) {
            $this->json(['error' => 'End date must be the same as or after the start date.'], 422);
            return;
        }
        $this->schedule->addBlockout($pastorId, $date, $endDate ?: null, $reason);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Added blockout {$date}" . ($endDate ? " to {$endDate}" : '') . " for pastor {$pastorId}.");
        $this->json(['success' => true]);
    }

    /**
     * Handle deleteBlockout.
     * @return void
     */
    public function deleteBlockout(): void
    {
        $this->requirePastorSecretaryOrAdmin();
        if (!$this->request->isPost()) {
            $this->json(['error' => 'Invalid method.'], 405);
            return;
        }
        $this->validateCsrfToken();
        $pastorId = (int)$this->request->input('pastor_id', 0);
        $id = (int)$this->request->input('blockout_id', 0);
        if ($pastorId < 1 || $id < 1) {
            $this->json(['error' => 'Missing data.'], 422);
            return;
        }
        $this->schedule->deleteBlockout($id, $pastorId);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Deleted blockout {$id} for pastor {$pastorId}.");
        $this->json(['success' => true]);
    }

    private function requirePastorSecretaryOrAdmin(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403);
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor', 'secretary'])) {
            $this->abort(403, 'You do not have permission to manage office hours.');
        }
    }

    private function resolvePastorId(array $pastors): ?int
    {
        $selected = (int)$this->request->query('pastor_id', 0);
        if ($selected <= 0) {
            $selected = (int)$this->request->input('pastor_id', 0);
        }
        if ($selected > 0) {
            return $selected;
        }
        $current = $this->app->auth()->currentUser();
        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)($current['id'] ?? 0)));
        if (in_array('pastor', $roles, true)) {
            return (int)$current['id'];
        }
        if (!empty($pastors)) {
            return (int)$pastors[0]['id'];
        }
        return null;
    }

    private function validTime(string $value): bool
    {
        return (bool)preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $value);
    }

    private function validDate(string $value): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $value);
        return $dt && $dt->format('Y-m-d') === $value;
    }
}
