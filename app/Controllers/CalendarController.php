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
use App\Services\CalendarService;
use DateInterval;
use DateTimeImmutable;

/**
 * Controller for CalendarController.
 */
class CalendarController extends Controller
{
    private CalendarService $calendar;

    /**
     * Handle __construct.
     * @param \App\Core\App $app
     * @return mixed
     */
    public function __construct(\App\Core\App $app)
    {
        parent::__construct($app);
        $this->calendar = new CalendarService($app->pdo(), $app->auth());
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        $roles = $user ? array_map('strtolower', $auth->getUserRoles((int)$user['id'])) : [];
        $categories = $this->filterRestrictedCategories($this->calendar->categories(), $roles);
        $selected = [];
        $defaultView = 'dayGridMonth';
        $canEditModal = in_array('administrator', $roles, true)
            || in_array('super-admin', $roles, true)
            || in_array('calendar_admin', $roles, true);

        if ($user) {
            $selected = $this->calendar->userCategoryPreferences((int)$user['id']);
            $settings = $this->calendar->userSettings((int)$user['id']);
            $defaultView = $settings['default_view'] ?? $defaultView;
        }

        $canManageEvents = $this->canManageEvents($roles);
        $canManageCategories = $this->canManageCategories($roles);

        $this->view('calendar/index', [
            'categories' => $categories,
            'preferences' => $selected,
            'defaultView' => $defaultView,
            'canManageEvents' => $canManageEvents,
            'canManageCategories' => $canManageCategories,
            'canManageCalendar' => $canManageEvents || $canManageCategories,
            'canSavePreferences' => (bool)$user,
            'canEditModal' => $canEditModal,
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Calendar',
        ]);
    }

    /**
     * Handle events.
     * @return void
     */
    public function events(): void
    {
        $startParam = $this->request->query('start');
        $endParam = $this->request->query('end');

        $start = $startParam ? new DateTimeImmutable($startParam) : new DateTimeImmutable('first day of this month');
        $end = $endParam ? new DateTimeImmutable($endParam) : $start->add(new DateInterval('P1M'));

        $categoryFilter = $this->request->query('categories', '');
        $categoryIds = [];
        if ($categoryFilter !== '') {
            $categoryIds = array_filter(array_map('intval', explode(',', $categoryFilter)));
        }

        $events = $this->calendar->events($start, $end, $categoryIds);
        $this->json($events);
    }

    /**
     * Handle savePreferences.
     * @return void
     */
    public function savePreferences(): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->json(['error' => 'Unauthorized'], 401);
            return;
        }

        $payload = json_decode($this->request->rawBody(), true);
        if (!is_array($payload)) {
            $payload = $this->request->all();
        }

        $this->validateCsrfTokenPayload($payload);

        $userId = (int)$auth->currentUser()['id'];
        $visibility = (array)($payload['visibility'] ?? []);
        $view = (string)($payload['default_view'] ?? 'dayGridMonth');

        $map = [];
        foreach ($visibility as $categoryId => $visible) {
            $map[(int)$categoryId] = (int)$visible === 1;
        }

        $this->calendar->saveCategoryPreferences($userId, $map);
        $this->calendar->saveUserSettings($userId, ['default_view' => $view]);

        $this->json(['status' => 'ok']);
    }

    /**
     * Handle moveEvent.
     * @param int $id
     * @return void
     */
    public function moveEvent(int $id): void
    {
        if (!$this->canManageEvents()) {
            $this->json(['error' => 'Forbidden'], 403);
            return;
        }

        $payload = json_decode($this->request->rawBody(), true);
        if (!is_array($payload)) {
            $payload = $this->request->all();
        }

        $this->validateCsrfTokenPayload($payload);

        $start = $payload['start'] ?? null;
        $end = $payload['end'] ?? null;
        if (!$start || !$end) {
            $this->json(['error' => 'Missing parameters'], 422);
            return;
        }

        $scope = $payload['scope'] ?? 'series';
        $originalStartInput = $payload['original_start'] ?? $start;

        $newStart = new DateTimeImmutable($start);
        $newEnd = new DateTimeImmutable($end);
        try {
            $originalStart = new DateTimeImmutable($originalStartInput);
        } catch (\Throwable $e) {
            $originalStart = $newStart;
        }

        $this->calendar->moveEvent(
            $id,
            $newStart,
            $newEnd,
            (string)$scope,
            $originalStart
        );
        $this->json(['status' => 'ok']);
    }

    private function canManageEvents(array $roles = null): bool
    {
        if ($roles === null) {
            $auth = $this->app->auth();
            $user = $auth->currentUser();
            if (!$user) {
                return false;
            }
            $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        }
        return in_array('administrator', $roles, true)
            || in_array('pastor', $roles, true)
            || in_array('secretary', $roles, true)
            || in_array('calendar_admin', $roles, true);
    }

    private function canManageCategories(array $roles = null): bool
    {
        if ($roles === null) {
            $auth = $this->app->auth();
            $user = $auth->currentUser();
            if (!$user) {
                return false;
            }
            $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        }
        return in_array('administrator', $roles, true)
            || in_array('pastor', $roles, true)
            || in_array('secretary', $roles, true)
            || in_array('calendar_admin', $roles, true)
            || in_array('elevated_role', $roles, true);
    }

    /**
     * Hide Pastor category unless user has allowed roles.
     */
    private function filterRestrictedCategories(array $categories, array $roles): array
    {
        $allowedForPastor = array_intersect($roles, ['administrator', 'pastor', 'secretary']);
        return array_values(array_filter($categories, function (array $category) use ($allowedForPastor) {
            $name = strtolower($category['name'] ?? '');
            $slug = strtolower($category['slug'] ?? '');
            $isPastorCategory = str_contains($name, 'pastor') || str_contains($slug, 'pastor');
            if ($isPastorCategory && empty($allowedForPastor)) {
                return false;
            }
            return true;
        }));
    }

    private function validateCsrfTokenPayload(array $payload): void
    {
        $token = $payload['_token'] ?? null;
        if (!$token || !hash_equals($this->csrfToken(), $token)) {
            $this->json(['error' => 'Invalid or missing security token.'], 419);
            exit;
        }
    }
}
