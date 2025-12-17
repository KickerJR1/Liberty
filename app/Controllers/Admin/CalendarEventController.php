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

use App\Services\CalendarService;

/**
 * Controller for CalendarEventController.
 */
class CalendarEventController extends BaseController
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
        $this->requireEventManager();

        $categories = $this->calendar->categories();
        $events = $this->fetchRecentEvents();
        $success = $this->request->query('success') ? 'Event saved.' : null;
        $error = $this->request->query('error') ? (string)$this->request->query('error') : null;

        $this->view('admin/calendar/events/index', [
            'categories' => $categories,
            'events' => $events,
            'success' => $success,
            'error' => $error,
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Calendar Events',
        ]);
    }

    /**
     * Handle create.
     * @return void
     */
    public function create(): void
    {
        $this->requireEventManager();

        $categories = $this->calendar->categories();
        $this->view('admin/calendar/events/form', [
            'categories' => $categories,
            'event' => null,
            'attachments' => [],
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Create Calendar Event',
        ]);
    }

    /**
     * Handle edit.
     * @param int $id
     * @return void
     */
    public function edit(int $id): void
    {
        $this->requireEventManager();

        $event = $this->calendar->eventById($id);
        if (!$event) {
            $this->abort(404, 'Event not found.');
        }

        $attachments = $this->fetchAttachments($id);

        $this->view('admin/calendar/events/form', [
            'categories' => $this->calendar->categories(),
            'event' => $event,
            'attachments' => $attachments,
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Edit Calendar Event',
        ]);
    }

    /**
     * Handle store.
     * @return void
     */
    public function store(): void
    {
        $this->requireEventManager();
        $this->validateCsrfToken();

        $eventId = $this->calendar->saveEvent($this->request->all());
        $this->handleAttachments($eventId);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Created calendar event #{$eventId}");
        $this->redirect('/admin/calendar/events?success=1');
    }

    /**
     * Handle update.
     * @param int $id
     * @return void
     */
    public function update(int $id): void
    {
        $this->requireEventManager();
        $this->validateCsrfToken();

        $payload = $this->request->all();
        $scope = $this->request->input('update_scope', 'series');
        $occurrenceStart = $this->request->input('occurrence_start');

        if ($scope === 'occurrence' && $occurrenceStart) {
            $event = $this->calendar->eventById($id);
            if ($event) {
                $this->calendar->addException($id, new \DateTimeImmutable($occurrenceStart));
            }
            $payload = $this->stripRecurrence($payload);
            $newEventId = $this->calendar->saveEvent($payload, null);
            $this->handleAttachments($newEventId);
            if ($delete = $this->request->input('delete_attachment')) {
                $this->deleteAttachment((int)$delete);
            }
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated single occurrence from calendar event #{$id} as new event #{$newEventId}");
            $this->redirect('/admin/calendar/events?success=1');
            return;
        }

        $this->calendar->saveEvent($payload, $id);
        $this->handleAttachments($id);

        if ($delete = $this->request->input('delete_attachment')) {
            $this->deleteAttachment((int)$delete);
        }

        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Updated calendar event #{$id}");
        $this->redirect('/admin/calendar/events?success=1');
    }

    /**
     * Handle destroy.
     * @param int $id
     * @return void
     */
    public function destroy(int $id): void
    {
        $this->requireEventManager();
        $this->validateCsrfToken();

        $scope = $this->request->input('scope', 'series');
        $occurrenceStart = $this->request->input('occurrence_start');

        if ($scope === 'occurrence' && $occurrenceStart) {
            $this->calendar->addException($id, new \DateTimeImmutable($occurrenceStart));
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Deleted single occurrence of calendar event #{$id}");
        } else {
            $this->calendar->softDeleteEvent($id);
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', "Deleted calendar event #{$id}");
        }
        $this->redirect('/admin/calendar/events?success=1');
    }

    private function fetchRecentEvents(): array
    {
        $stmt = $this->app->pdo()->prepare("
            SELECT e.id, e.title, e.start_at, e.end_at, e.visibility, c.name AS category_name
            FROM calendar_events e
            INNER JOIN calendar_categories c ON c.id = e.category_id
            WHERE e.is_deleted = 0
            ORDER BY e.start_at DESC
            LIMIT 50
        ");
        $stmt->execute();
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    private function fetchAttachments(int $eventId): array
    {
        $stmt = $this->app->pdo()->prepare('SELECT * FROM calendar_event_attachments WHERE event_id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $eventId]);
        return $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
    }

    private function handleAttachments(int $eventId): void
    {
        $files = $this->request->file('attachments');
        if (!$files || empty($files['name'])) {
            return;
        }

        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $tmps = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
        $types = is_array($files['type'] ?? null) ? $files['type'] : [$files['type'] ?? null];
        $sizes = is_array($files['size'] ?? null) ? $files['size'] : [$files['size'] ?? null];

        $hasFile = false;
        foreach ($names as $name) {
            if (!empty($name)) {
                $hasFile = true;
                break;
            }
        }
        if (!$hasFile) {
            return;
        }

        $count = count($names);
        $uploadDir = base_path('public/uploads/calendar');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $stmt = $this->app->pdo()->prepare("
            INSERT INTO calendar_event_attachments (event_id, file_name, file_path, file_size, mime_type, uploaded_by)
            VALUES (:event, :name, :path, :size, :mime, :user)
        ");
        $userId = $this->app->auth()->currentUser()['id'] ?? null;

        for ($i = 0; $i < $count; $i++) {
            if (empty($names[$i])) {
                continue;
            }
            $tmp = $tmps[$i];
            if (!is_uploaded_file($tmp)) {
                continue;
            }
            $cleanName = preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $names[$i]);
            $targetName = uniqid('calendar_', true) . '_' . $cleanName;
            $targetPath = $uploadDir . DIRECTORY_SEPARATOR . $targetName;
            if (!move_uploaded_file($tmp, $targetPath)) {
                continue;
            }
            $stmt->execute([
                'event' => $eventId,
                'name' => $cleanName,
                'path' => '/uploads/calendar/' . $targetName,
                'size' => isset($sizes[$i]) ? (int)$sizes[$i] : null,
                'mime' => $types[$i] ?? null,
                'user' => $userId,
            ]);
        }
    }

    private function deleteAttachment(int $attachmentId): void
    {
        $stmt = $this->app->pdo()->prepare('UPDATE calendar_event_attachments SET deleted_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $attachmentId]);
    }

    private function requireEventManager(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403);
        }
        $roles = array_map('strtolower', $auth->getUserRoles((int)$user['id']));
        if (!in_array('administrator', $roles, true)
            && !in_array('pastor', $roles, true)
            && !in_array('secretary', $roles, true)
            && !in_array('calendar_admin', $roles, true)
        ) {
            $this->abort(403, 'Insufficient permissions to manage calendar events.');
        }
    }

    private function stripRecurrence(array $payload): array
    {
        $payload['recurrence_type'] = 'none';
        $payload['recurrence_interval'] = 0;
        $payload['recurrence_weekdays'] = null;
        $payload['recurrence_ends_on'] = 'never';
        $payload['recurrence_until'] = null;
        $payload['recurrence_count'] = null;
        $payload['recurrence_month_mode'] = null;
        $payload['recurrence_month_day'] = null;
        $payload['recurrence_month_week'] = null;
        $payload['recurrence_month_weekday'] = null;
        $payload['recurrence_year_mode'] = null;
        $payload['recurrence_year_month'] = null;
        $payload['recurrence_year_day'] = null;
        $payload['recurrence_year_week'] = null;
        $payload['recurrence_year_weekday'] = null;
        $payload['recurrence_year_julian'] = null;
        return $payload;
    }
}
