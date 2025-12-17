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
use DateTimeImmutable;

/**
 * Controller for PastorCalendarController.
 */
class PastorCalendarController extends BaseController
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
        $this->requirePastorOrSecretary();
        $this->schedule = new PastorScheduleService($app->pdo());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $current = $this->app->auth()->currentUser();
        $pastors = $this->schedule->pastors();
        $selectedPastorId = $this->resolvePastorId($pastors, (int)($current['id'] ?? 0));
        $monthParam = $this->request->query('month', date('Y-m'));
        $month = $this->normalizeMonth($monthParam);

        $appointments = $this->schedule->appointmentsForCalendar($selectedPastorId);
        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)($current['id'] ?? 0)));
        $isSecretaryOnly = in_array('secretary', $roles, true) && !in_array('pastor', $roles, true) && !in_array('administrator', $roles, true);

        if ((int)($current['id'] ?? 0) === $selectedPastorId && in_array('pastor', $roles, true)) {
            $this->schedule->markPastorSeen($selectedPastorId);
            // mark notifications read when viewing calendar
            foreach ($this->app->notifications()->recent((int)$current['id'], 50) as $note) {
                if ((int)$note['is_read'] === 0) {
                    $this->app->notifications()->markRead((int)$current['id'], (int)$note['id']);
                }
            }
        }

        $this->view('admin/pastor/calendar', [
            'appointments' => $appointments,
            'maskNames' => $isSecretaryOnly,
            'pastors' => $pastors,
            'selectedPastorId' => $selectedPastorId,
            'month' => $month->format('Y-m'),
        ], [
            'title' => 'Pastor Calendar',
        ]);
    }

    private function requirePastorOrSecretary(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403);
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!array_intersect($roles, ['administrator', 'pastor', 'secretary'])) {
            $this->abort(403, 'You do not have permission to view this calendar.');
        }
    }

    private function resolvePastorId(array $pastors, int $currentUserId): int
    {
        $param = (int)$this->request->query('pastor_id', 0);
        if ($param > 0) {
            return $param;
        }
        $ids = array_column($pastors, 'id');
        if (in_array($currentUserId, $ids, true)) {
            return $currentUserId;
        }
        return $ids[0] ?? 0;
    }

    private function normalizeMonth(string $value): DateTimeImmutable
    {
        try {
            $dt = new DateTimeImmutable($value . '-01');
            return $dt;
        } catch (\Throwable $e) {
            return new DateTimeImmutable(date('Y-m-01'));
        }
    }
}
