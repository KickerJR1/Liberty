<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for CalendarService.
 */
namespace App\Services;

use App\Core\Auth;
use DateInterval;
use DateTimeImmutable;
use DateTimeInterface;
use PDO;

class CalendarService
{
    private PDO $pdo;
    private Auth $auth;

    public function __construct(PDO $pdo, Auth $auth)
    {
        $this->pdo = $pdo;
        $this->auth = $auth;
    }

    public function categories(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM calendar_categories WHERE deleted_at IS NULL';
        if ($activeOnly) {
            $sql .= ' AND is_active = 1';
        }
        $sql .= ' ORDER BY name ASC';
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function categoryById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM calendar_categories WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function saveCategory(array $payload, ?int $id = null): int
    {
        $data = [
            'name' => trim($payload['name'] ?? ''),
            'slug' => $this->slugify($payload['name'] ?? ''),
            'description' => trim($payload['description'] ?? ''),
            'color' => $this->sanitizeColor($payload['color'] ?? '#0d6efd'),
            'default_visibility' => $payload['default_visibility'] === 'private' ? 'private' : 'public',
            'is_active' => !empty($payload['is_active']) ? 1 : 0,
            'user' => $this->auth->currentUser()['id'] ?? null,
        ];

        if ($data['name'] === '') {
            throw new \InvalidArgumentException('Category name is required.');
        }

        if ($id) {
            $stmt = $this->pdo->prepare("
                UPDATE calendar_categories
                SET name = :name,
                    slug = :slug,
                    description = :description,
                    color = :color,
                    default_visibility = :visibility,
                    is_active = :is_active,
                    updated_by = :user
                WHERE id = :id
            ");
            $stmt->execute([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?: null,
                'color' => $data['color'],
                'visibility' => $data['default_visibility'],
                'is_active' => $data['is_active'],
                'user' => $data['user'],
                'id' => $id,
            ]);
            return $id;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO calendar_categories (name, slug, description, color, default_visibility, is_active, created_by, updated_by)
            VALUES (:name, :slug, :description, :color, :visibility, :is_active, :user, :user)
        ");
        $stmt->execute([
            'name' => $data['name'],
            'slug' => $data['slug'],
            'description' => $data['description'] ?: null,
            'color' => $data['color'],
            'visibility' => $data['default_visibility'],
            'is_active' => $data['is_active'],
            'user' => $data['user'],
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function deleteCategory(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE calendar_categories SET deleted_at = NOW(), is_active = 0 WHERE id = :id');
        $stmt->execute(['id' => $id]);

        // Also soft-delete events in this category to avoid orphaned visible events
        $evt = $this->pdo->prepare('UPDATE calendar_events SET is_deleted = 1, deleted_at = NOW() WHERE category_id = :id');
        $evt->execute(['id' => $id]);
    }

    public function events(DateTimeInterface $start, DateTimeInterface $end, array $categoryIds = []): array
    {
        $params = [
            'start' => $start->format('Y-m-d H:i:s'),
            'end' => $end->format('Y-m-d H:i:s'),
        ];

        $sql = "
            SELECT e.*, c.name AS category_name, c.color AS category_color
            FROM calendar_events e
            INNER JOIN calendar_categories c ON c.id = e.category_id
            WHERE e.is_deleted = 0
              AND e.deleted_at IS NULL
              AND c.deleted_at IS NULL
              AND (
                (e.recurrence_type = 'none' AND e.start_at <= :end AND e.end_at >= :start)
                OR
                (e.recurrence_type <> 'none' AND e.start_at <= :end)
              )
        ";

        if (!empty($categoryIds)) {
            $holders = [];
            foreach ($categoryIds as $idx => $categoryId) {
                $key = 'cat_' . $idx;
                $holders[] = ':' . $key;
                $params[$key] = $categoryId;
            }
            $sql .= ' AND e.category_id IN (' . implode(',', $holders) . ')';
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $events = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $exceptions = $this->loadExceptions(array_column($events, 'id'));

        return $this->expandEvents($events, $start, $end, $exceptions);
    }

    public function eventById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT e.*, c.name AS category_name, c.color AS category_color
            FROM calendar_events e
            INNER JOIN calendar_categories c ON c.id = e.category_id
            WHERE e.id = :id LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function saveEvent(array $payload, ?int $id = null): int
    {
        $title = trim($payload['title'] ?? '');
        $categoryId = (int)($payload['category_id'] ?? 0);
        if ($title === '' || $categoryId <= 0) {
            throw new \InvalidArgumentException('Title and category are required.');
        }

        $start = new DateTimeImmutable($payload['start_at'] ?? 'now');
        $endInput = $payload['end_at'] ?? $payload['start_at'] ?? null;
        $end = $endInput ? new DateTimeImmutable($endInput) : $start;
        if ($end <= $start) {
            $end = $start->add(new DateInterval('PT1H'));
        }

        $visibility = $payload['visibility'] === 'private' ? 'private' : 'public';
        $allDay = !empty($payload['all_day']) ? 1 : 0;
        if ($allDay) {
            $start = $start->setTime(0, 0);
            $end = $end->setTime(23, 59, 59);
        }

        $recurrenceTypeInput = $payload['recurrence_type'] ?? 'none';
        $recurrenceType = in_array($recurrenceTypeInput, ['none','daily','weekly','monthly','yearly'], true)
            ? $recurrenceTypeInput
            : 'none';
        $recurrenceInterval = max(1, (int)($payload['recurrence_interval'] ?? 1));
        $recurrenceEndsOnInput = $payload['recurrence_ends_on'] ?? 'never';
        $recurrenceEndsOn = in_array($recurrenceEndsOnInput, ['never','date','count'], true)
            ? $recurrenceEndsOnInput
            : 'never';
        $recurrenceUntil = !empty($payload['recurrence_until']) ? $payload['recurrence_until'] : null;
        $recurrenceCount = isset($payload['recurrence_count']) ? (int)$payload['recurrence_count'] : null;
        $recurrenceWeekdays = null;
        $recurrenceMonthMode = null;
        $recurrenceMonthDay = null;
        $recurrenceMonthWeek = null;
        $recurrenceMonthWeekday = null;
        $recurrenceYearMode = null;
        $recurrenceYearMonth = null;
        $recurrenceYearDay = null;
        $recurrenceYearWeek = null;
        $recurrenceYearWeekday = null;
        $recurrenceYearJulian = null;

        if ($recurrenceType === 'weekly') {
            $days = array_filter((array)($payload['recurrence_weekdays'] ?? []));
            $recurrenceWeekdays = implode(',', array_map('strtolower', $days));
        }
        if ($recurrenceType === 'monthly') {
            $recurrenceMonthMode = in_array($payload['recurrence_month_mode'] ?? 'day_of_month', ['day_of_month','nth_weekday'], true)
                ? $payload['recurrence_month_mode']
                : 'day_of_month';
            if ($recurrenceMonthMode === 'day_of_month') {
                $recurrenceMonthDay = max(1, min(31, (int)($payload['recurrence_month_day'] ?? (int)$start->format('d'))));
            } else {
                $recurrenceMonthWeek = (int)($payload['recurrence_month_week'] ?? 1); // 1-4 or -1 for last
                if (!in_array($recurrenceMonthWeek, [1,2,3,4,-1], true)) {
                    $recurrenceMonthWeek = 1;
                }
                $recurrenceMonthWeekday = strtolower(trim((string)($payload['recurrence_month_weekday'] ?? $start->format('D'))));
            }
        }
        if ($recurrenceType === 'yearly') {
            $recurrenceYearMode = in_array($payload['recurrence_year_mode'] ?? 'date', ['date','nth_weekday','julian'], true)
                ? $payload['recurrence_year_mode']
                : 'date';
            if ($recurrenceYearMode === 'date') {
                $recurrenceYearMonth = max(1, min(12, (int)($payload['recurrence_year_month'] ?? (int)$start->format('m'))));
                $recurrenceYearDay = max(1, min(31, (int)($payload['recurrence_year_day'] ?? (int)$start->format('d'))));
            } elseif ($recurrenceYearMode === 'nth_weekday') {
                $recurrenceYearMonth = max(1, min(12, (int)($payload['recurrence_year_month'] ?? (int)$start->format('m'))));
                $recurrenceYearWeek = (int)($payload['recurrence_year_week'] ?? 1); // 1-4 or -1
                if (!in_array($recurrenceYearWeek, [1,2,3,4,-1], true)) {
                    $recurrenceYearWeek = 1;
                }
                $recurrenceYearWeekday = strtolower(trim((string)($payload['recurrence_year_weekday'] ?? $start->format('D'))));
            } elseif ($recurrenceYearMode === 'julian') {
                $recurrenceYearJulian = max(1, min(366, (int)($payload['recurrence_year_julian'] ?? $start->format('z') + 1)));
            }
        }

        if ($recurrenceType === 'none') {
            $recurrenceUntil = null;
            $recurrenceCount = null;
        } else {
            if ($recurrenceEndsOn !== 'date') {
                $recurrenceUntil = null;
            }
            if ($recurrenceEndsOn !== 'count') {
                $recurrenceCount = null;
            }
        }

        $data = [
            'category_id' => $categoryId,
            'title' => $title,
            'description' => trim($payload['description'] ?? ''),
            'location' => trim($payload['location'] ?? ''),
            'start_at' => $start->format('Y-m-d H:i:s'),
            'end_at' => $end->format('Y-m-d H:i:s'),
            'all_day' => $allDay,
            'visibility' => $visibility,
            'recurrence_type' => $recurrenceType,
            'recurrence_interval' => $recurrenceType === 'none' ? 0 : $recurrenceInterval,
            'recurrence_weekdays' => $recurrenceWeekdays,
            'recurrence_ends_on' => $recurrenceType === 'none' ? 'never' : $recurrenceEndsOn,
            'recurrence_until' => $recurrenceUntil,
            'recurrence_count' => $recurrenceType === 'none' ? null : $recurrenceCount,
            'recurrence_month_mode' => $recurrenceMonthMode,
            'recurrence_month_day' => $recurrenceMonthDay,
            'recurrence_month_week' => $recurrenceMonthWeek,
            'recurrence_month_weekday' => $recurrenceMonthWeekday,
            'recurrence_year_mode' => $recurrenceYearMode,
            'recurrence_year_month' => $recurrenceYearMonth,
            'recurrence_year_day' => $recurrenceYearDay,
            'recurrence_year_week' => $recurrenceYearWeek,
            'recurrence_year_weekday' => $recurrenceYearWeekday,
            'recurrence_year_julian' => $recurrenceYearJulian,
            'user' => $this->auth->currentUser()['id'] ?? null,
        ];

        if ($id) {
            $stmt = $this->pdo->prepare("
                UPDATE calendar_events
                SET category_id = :category_id,
                    title = :title,
                    description = :description,
                    location = :location,
                    start_at = :start_at,
                    end_at = :end_at,
                    all_day = :all_day,
                    visibility = :visibility,
                    recurrence_type = :recurrence_type,
                    recurrence_interval = :recurrence_interval,
                    recurrence_weekdays = :recurrence_weekdays,
                    recurrence_ends_on = :recurrence_ends_on,
                    recurrence_until = :recurrence_until,
                    recurrence_count = :recurrence_count,
                    recurrence_month_mode = :recurrence_month_mode,
                    recurrence_month_day = :recurrence_month_day,
                    recurrence_month_week = :recurrence_month_week,
                    recurrence_month_weekday = :recurrence_month_weekday,
                    recurrence_year_mode = :recurrence_year_mode,
                    recurrence_year_month = :recurrence_year_month,
                    recurrence_year_day = :recurrence_year_day,
                    recurrence_year_week = :recurrence_year_week,
                    recurrence_year_weekday = :recurrence_year_weekday,
                    recurrence_year_julian = :recurrence_year_julian,
                    updated_by = :user
                WHERE id = :id
            ");
            $stmt->execute($data + ['id' => $id]);
            return $id;
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO calendar_events (
                category_id, title, description, location,
                start_at, end_at, all_day, visibility,
                recurrence_type, recurrence_interval, recurrence_weekdays,
                recurrence_ends_on, recurrence_until, recurrence_count,
                recurrence_month_mode, recurrence_month_day, recurrence_month_week, recurrence_month_weekday,
                recurrence_year_mode, recurrence_year_month, recurrence_year_day, recurrence_year_week, recurrence_year_weekday, recurrence_year_julian,
                created_by, updated_by
            ) VALUES (
                :category_id, :title, :description, :location,
                :start_at, :end_at, :all_day, :visibility,
                :recurrence_type, :recurrence_interval, :recurrence_weekdays,
                :recurrence_ends_on, :recurrence_until, :recurrence_count,
                :recurrence_month_mode, :recurrence_month_day, :recurrence_month_week, :recurrence_month_weekday,
                :recurrence_year_mode, :recurrence_year_month, :recurrence_year_day, :recurrence_year_week, :recurrence_year_weekday, :recurrence_year_julian,
                :user, :user
            )
        ");
        $stmt->execute($data);
        return (int)$this->pdo->lastInsertId();
    }

    public function softDeleteEvent(int $id): void
    {
        $stmt = $this->pdo->prepare('UPDATE calendar_events SET is_deleted = 1, deleted_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function moveEvent(int $id, DateTimeInterface $start, DateTimeInterface $end, string $scope = 'series', ?DateTimeInterface $originalStart = null): void
    {
        $scope = in_array($scope, ['series', 'occurrence'], true) ? $scope : 'series';
        $event = $this->eventById($id);
        if (!$event) {
            return;
        }

        $isRecurring = strtolower((string)$event['recurrence_type']) !== 'none';

        if ($isRecurring && $scope === 'occurrence') {
            $this->addException($id, $originalStart ?? $start);

            // Create a detached single event at the new time, leaving the series intact.
            $payload = $event;
            $payload['start_at'] = $start->format('Y-m-d H:i:s');
            $payload['end_at'] = $end->format('Y-m-d H:i:s');
            $payload['recurrence_type'] = 'none';
            $payload['recurrence_ends_on'] = 'never';
            $payload['recurrence_interval'] = 0;
            $payload['recurrence_weekdays'] = null;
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

            $this->saveEvent($payload, null);
            return;
        }

        $stmt = $this->pdo->prepare("
            UPDATE calendar_events
            SET start_at = :start, end_at = :end, updated_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute([
            'start' => $start->format('Y-m-d H:i:s'),
            'end' => $end->format('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    public function userCategoryPreferences(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT category_id, is_visible FROM calendar_preferences WHERE user_id = :user');
        $stmt->execute(['user' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $out = [];
        foreach ($rows as $row) {
            $out[(int)$row['category_id']] = (int)$row['is_visible'] === 1;
        }
        return $out;
    }

    public function saveCategoryPreferences(int $userId, array $visibilityMap): void
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare('DELETE FROM calendar_preferences WHERE user_id = :user');
            $stmt->execute(['user' => $userId]);

            if (!empty($visibilityMap)) {
                $stmt = $this->pdo->prepare("
                    INSERT INTO calendar_preferences (user_id, category_id, is_visible)
                    VALUES (:user, :category, :visible)
                ");
                foreach ($visibilityMap as $categoryId => $visible) {
                    $stmt->execute([
                        'user' => $userId,
                        'category' => $categoryId,
                        'visible' => $visible ? 1 : 0,
                    ]);
                }
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function userSettings(int $userId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM calendar_user_settings WHERE user_id = :user LIMIT 1');
        $stmt->execute(['user' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: [
            'user_id' => $userId,
            'default_view' => 'dayGridMonth',
        ];
    }

    public function saveUserSettings(int $userId, array $settings): void
    {
        $view = $settings['default_view'] ?? 'dayGridMonth';
        $allowed = ['dayGridMonth','timeGridWeek','timeGridDay','listMonth'];
        if (!in_array($view, $allowed, true)) {
            $view = 'dayGridMonth';
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO calendar_user_settings (user_id, default_view)
            VALUES (:user, :view)
            ON DUPLICATE KEY UPDATE default_view = VALUES(default_view), updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            'user' => $userId,
            'view' => $view,
        ]);
    }

    private function expandEvents(array $events, DateTimeInterface $windowStart, DateTimeInterface $windowEnd, array $exceptions = []): array
    {
        $occurrences = [];
        $canSeePrivate = $this->canSeePrivateDetails();

        foreach ($events as $event) {
            $eventExceptions = $exceptions[(int)$event['id']] ?? [];
            $series = $this->generateOccurrences($event, $windowStart, $windowEnd, $eventExceptions);
            foreach ($series as $occurrence) {
                if ($event['visibility'] === 'private' && !$canSeePrivate) {
                    $occurrence['title'] = 'Private Event';
                    $occurrence['masked'] = true;
                    $occurrence['meta']['description'] = null;
                    $occurrence['meta']['location'] = null;
                }
                $occurrences[] = $occurrence;
            }
        }

        return $occurrences;
    }

    private function generateOccurrences(array $event, DateTimeInterface $windowStart, DateTimeInterface $windowEnd, array $exclusions = []): array
    {
        // Normalize recurrence data to avoid casing/whitespace issues from storage.
        $type = strtolower(trim($event['recurrence_type'] ?? 'none'));
        if (!in_array($type, ['none', 'daily', 'weekly', 'monthly', 'yearly'], true)) {
            $type = 'none';
        }
        $event['recurrence_type'] = $type;
        $event['recurrence_interval'] = max(1, (int)($event['recurrence_interval'] ?? 1));
        if (!empty($event['recurrence_weekdays'])) {
            $days = array_filter(array_map('trim', explode(',', strtolower((string)$event['recurrence_weekdays']))));
            $event['recurrence_weekdays'] = implode(',', $days);
        }

        $baseStart = new DateTimeImmutable($event['start_at']);
        $baseEnd = new DateTimeImmutable($event['end_at']);

        if ($event['recurrence_type'] === 'none') {
            if ($baseEnd < $windowStart || $baseStart > $windowEnd) {
                return [];
            }
            if ($this->isExcluded($baseStart, $exclusions)) {
                return [];
            }
            return [$this->formatOccurrence($event, $baseStart, $baseEnd)];
        }

        if ($event['recurrence_type'] === 'weekly') {
            return $this->generateWeeklyOccurrences($event, $baseStart, $baseEnd, $windowStart, $windowEnd, $exclusions);
        }
        if ($event['recurrence_type'] === 'monthly') {
            return $this->generateMonthlyOccurrences($event, $baseStart, $baseEnd, $windowStart, $windowEnd, $exclusions);
        }
        if ($event['recurrence_type'] === 'yearly') {
            return $this->generateYearlyOccurrences($event, $baseStart, $baseEnd, $windowStart, $windowEnd, $exclusions);
        }

        $occurrences = [];
        $limit = 400;
        $count = 0;
        $currentStart = $baseStart;
        $currentEnd = $baseEnd;
        $event['_base_start'] = $baseStart;

        $untilDate = !empty($event['recurrence_until']) ? new DateTimeImmutable($event['recurrence_until'] . ' 23:59:59') : null;
        $remaining = $event['recurrence_count'] ? (int)$event['recurrence_count'] : null;

        while ($count < $limit) {
            if ($currentEnd < $windowStart) {
                [$currentStart, $currentEnd] = $this->nextOccurrence($event, $currentStart, $currentEnd);
                if (!$currentStart) {
                    break;
                }
                continue;
            }

            if ($untilDate && $currentStart > $untilDate) {
                break;
            }

            if ($remaining !== null && $remaining <= 0) {
                break;
            }

            if ($currentStart > $windowEnd) {
                break;
            }

            if (!$this->isExcluded($currentStart, $exclusions)) {
                $occurrences[] = $this->formatOccurrence($event, $currentStart, $currentEnd);
            }
            $count++;
            if ($remaining !== null) {
                $remaining--;
            }

            [$currentStart, $currentEnd] = $this->nextOccurrence($event, $currentStart, $currentEnd);
            if (!$currentStart) {
                break;
            }
        }

        return $occurrences;
    }

    private function nextOccurrence(array $event, DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        $interval = max(1, (int)$event['recurrence_interval']);

        return match ($event['recurrence_type']) {
            'daily' => [$start->add(new DateInterval("P{$interval}D")), $end->add(new DateInterval("P{$interval}D"))],
            'weekly' => $this->nextWeeklyOccurrence($event, $start, $end, $interval),
            'monthly' => [$start->add(new DateInterval("P{$interval}M")), $end->add(new DateInterval("P{$interval}M"))],
            'yearly' => [$start->add(new DateInterval("P{$interval}Y")), $end->add(new DateInterval("P{$interval}Y"))],
            default => [null, null],
        };
    }

    private function nextWeeklyOccurrence(array $event, DateTimeImmutable $start, DateTimeImmutable $end, int $interval): array
    {
        $weekdays = array_filter(array_map('trim', explode(',', strtolower((string)$event['recurrence_weekdays']))));
        if (empty($weekdays)) {
            $weekdays = [strtolower($start->format('D'))];
        }

        $baseStart = $event['_base_start'] ?? $start;
        $current = $start;
        $attempts = 0;
        $maxAttempts = 14 * $interval;

        while ($attempts < $maxAttempts) {
            $current = $current->add(new DateInterval('P1D'));
            $endCandidate = $end->add(new DateInterval('P1D'));
            $attempts++;

            $daysFromBase = (int)$baseStart->diff($current)->format('%a');
            if ($daysFromBase < 0) {
                continue;
            }
            $weeksFromBase = intdiv($daysFromBase, 7);
            if ($weeksFromBase % $interval !== 0) {
                continue;
            }

            if (in_array(strtolower($current->format('D')), $weekdays, true)) {
                return [$current, $endCandidate];
            }
        }

        // fallback: jump interval weeks
        return [$start->add(new DateInterval("P{$interval}W")), $end->add(new DateInterval("P{$interval}W"))];
    }

    private function generateWeeklyOccurrences(array $event, DateTimeImmutable $baseStart, DateTimeImmutable $baseEnd, DateTimeInterface $windowStart, DateTimeInterface $windowEnd, array $exclusions = []): array
    {
        $weekdays = array_filter(array_map('trim', explode(',', strtolower((string)$event['recurrence_weekdays']))));
        if (empty($weekdays)) {
            $weekdays = [strtolower($baseStart->format('D'))];
        }
        $intervalWeeks = max(1, (int)$event['recurrence_interval']);
        $untilDate = !empty($event['recurrence_until']) ? new DateTimeImmutable($event['recurrence_until'] . ' 23:59:59') : null;
        $remaining = $event['recurrence_count'] ? (int)$event['recurrence_count'] : null;
        $duration = $baseStart->diff($baseEnd);

        // Start scanning from the later of windowStart or baseStart
        $cursor = $windowStart > $baseStart ? $windowStart : $baseStart;
        $cursor = DateTimeImmutable::createFromInterface($cursor);

        $occurrences = [];
        $limit = 500; // hard guard

        while ($limit-- > 0) {
            // Move cursor to the next day until we hit a valid weekday
            $cursor = $cursor->setTime((int)$baseStart->format('H'), (int)$baseStart->format('i'));
            if (!in_array(strtolower($cursor->format('D')), $weekdays, true)) {
                $cursor = $cursor->add(new DateInterval('P1D'));
                continue;
            }

            $daysFromBase = (int)$baseStart->diff($cursor)->format('%a');
            $weeksFromBase = intdiv($daysFromBase, 7);
            if ($weeksFromBase % $intervalWeeks !== 0) {
                $cursor = $cursor->add(new DateInterval('P1D'));
                continue;
            }

            $end = $cursor->add($duration);

            if ($untilDate && $cursor > $untilDate) {
                break;
            }
            if ($remaining !== null && $remaining <= 0) {
                break;
            }
            if ($cursor > $windowEnd) {
                break;
            }

            if ($end >= $windowStart && !$this->isExcluded($cursor, $exclusions)) {
                $occurrences[] = $this->formatOccurrence($event, $cursor, $end);
                if ($remaining !== null) {
                    $remaining--;
                }
            }

            // jump to the next candidate day
            $cursor = $cursor->add(new DateInterval('P1D'));
        }

        return $occurrences;
    }

    private function generateMonthlyOccurrences(array $event, DateTimeImmutable $baseStart, DateTimeImmutable $baseEnd, DateTimeInterface $windowStart, DateTimeInterface $windowEnd, array $exclusions = []): array
    {
        $intervalMonths = max(1, (int)$event['recurrence_interval']);
        $untilDate = !empty($event['recurrence_until']) ? new DateTimeImmutable($event['recurrence_until'] . ' 23:59:59') : null;
        $remaining = $event['recurrence_count'] ? (int)$event['recurrence_count'] : null;
        $duration = $baseStart->diff($baseEnd);

        $mode = $event['recurrence_month_mode'] ?? 'day_of_month';
        $dayOfMonth = (int)($event['recurrence_month_day'] ?? (int)$baseStart->format('d'));
        $week = (int)($event['recurrence_month_week'] ?? 1); // 1-4 or -1
        $weekday = strtolower((string)($event['recurrence_month_weekday'] ?? $baseStart->format('D')));

        $cursor = new DateTimeImmutable($baseStart->format('Y-m-01 00:00:00'));
        // Move cursor to current window month if needed
        while ($cursor < $windowStart) {
            $cursor = $cursor->add(new DateInterval("P{$intervalMonths}M"));
        }

        $occurrences = [];
        $limit = 300;
        while ($limit-- > 0) {
            if ($untilDate && $cursor > $untilDate) {
                break;
            }
            if ($cursor > $windowEnd) {
                break;
            }

            $occStart = $this->monthlyOccurrenceDate($cursor, $mode, $dayOfMonth, $week, $weekday, $baseStart);
            if ($occStart) {
                $occEnd = $occStart->add($duration);
                if ($occEnd >= $windowStart && $occStart <= $windowEnd && !$this->isExcluded($occStart, $exclusions)) {
                    $occurrences[] = $this->formatOccurrence($event, $occStart, $occEnd);
                    if ($remaining !== null) {
                        $remaining--;
                        if ($remaining <= 0) {
                            break;
                        }
                    }
                }
            }
            $cursor = $cursor->add(new DateInterval("P{$intervalMonths}M"));
        }

        return $occurrences;
    }

    private function monthlyOccurrenceDate(DateTimeImmutable $monthStart, string $mode, int $day, int $week, string $weekday, DateTimeImmutable $baseStart): ?DateTimeImmutable
    {
        if ($mode === 'nth_weekday') {
            $target = $this->nthWeekdayOfMonth($monthStart, $weekday, $week);
            if ($target) {
                return $target->setTime((int)$baseStart->format('H'), (int)$baseStart->format('i'));
            }
            return null;
        }

        // day_of_month mode
        $day = max(1, min(31, $day));
        $candidate = $monthStart->setDate((int)$monthStart->format('Y'), (int)$monthStart->format('m'), 1);
        $lastDay = (int)$candidate->format('t');
        $day = min($day, $lastDay);
        return $candidate->setDate((int)$candidate->format('Y'), (int)$candidate->format('m'), $day)
            ->setTime((int)$baseStart->format('H'), (int)$baseStart->format('i'));
    }

    private function nthWeekdayOfMonth(DateTimeImmutable $monthStart, string $weekday, int $week): ?DateTimeImmutable
    {
        $weekday = strtolower(substr($weekday, 0, 3));
        $week = in_array($week, [1,2,3,4,-1], true) ? $week : 1;

        $firstDayWeekday = strtolower($monthStart->format('D'));
        $offset = (array_search($weekday, ['sun','mon','tue','wed','thu','fri','sat'], true) - array_search($firstDayWeekday, ['sun','mon','tue','wed','thu','fri','sat'], true) + 7) % 7;
        $firstOccurrence = $monthStart->add(new DateInterval("P{$offset}D"));

        if ($week === -1) {
            // last occurrence
            $lastDay = (int)$monthStart->format('t');
            $lastDate = $monthStart->setDate((int)$monthStart->format('Y'), (int)$monthStart->format('m'), $lastDay);
            $backOffset = (array_search(strtolower($lastDate->format('D')), ['sun','mon','tue','wed','thu','fri','sat'], true) - array_search($weekday, ['sun','mon','tue','wed','thu','fri','sat'], true) + 7) % 7;
            return $lastDate->sub(new DateInterval("P{$backOffset}D"));
        }

        $target = $firstOccurrence->add(new DateInterval('P' . (7 * ($week - 1)) . 'D'));
        if ($target->format('m') !== $monthStart->format('m')) {
            return null;
        }
        return $target;
    }

    private function generateYearlyOccurrences(array $event, DateTimeImmutable $baseStart, DateTimeImmutable $baseEnd, DateTimeInterface $windowStart, DateTimeInterface $windowEnd, array $exclusions = []): array
    {
        $intervalYears = max(1, (int)$event['recurrence_interval']);
        $untilDate = !empty($event['recurrence_until']) ? new DateTimeImmutable($event['recurrence_until'] . ' 23:59:59') : null;
        $remaining = $event['recurrence_count'] ? (int)$event['recurrence_count'] : null;
        $mode = $event['recurrence_year_mode'] ?? 'date';
        $occurrences = [];
        $limit = 200;
        $duration = $baseStart->diff($baseEnd);

        $cursorYear = (int)$windowStart->format('Y');
        if ($cursorYear < (int)$baseStart->format('Y')) {
            $cursorYear = (int)$baseStart->format('Y');
        }

        while ($limit-- > 0) {
            if ($untilDate && (new DateTimeImmutable("{$cursorYear}-12-31")) > $untilDate && $cursorYear > (int)$untilDate->format('Y')) {
                break;
            }

            $occStart = $this->yearlyOccurrenceDate($event, $cursorYear, $baseStart);
            if ($occStart) {
                $occEnd = $occStart->add($duration);
                if ($occEnd >= $windowStart && $occStart <= $windowEnd && !$this->isExcluded($occStart, $exclusions)) {
                    $occurrences[] = $this->formatOccurrence($event, $occStart, $occEnd);
                    if ($remaining !== null) {
                        $remaining--;
                        if ($remaining <= 0) {
                            break;
                        }
                    }
                }
            }

            $cursorYear += $intervalYears;
            if ($occStart && $occStart > $windowEnd) {
                break;
            }
        }

        return $occurrences;
    }

    private function yearlyOccurrenceDate(array $event, int $year, DateTimeImmutable $baseStart): ?DateTimeImmutable
    {
        $mode = $event['recurrence_year_mode'] ?? 'date';
        if ($mode === 'nth_weekday') {
            $month = max(1, min(12, (int)($event['recurrence_year_month'] ?? (int)$baseStart->format('m'))));
            $week = (int)($event['recurrence_year_week'] ?? 1);
            $weekday = strtolower((string)($event['recurrence_year_weekday'] ?? $baseStart->format('D')));
            $monthStart = (new DateTimeImmutable())->setDate($year, $month, 1)->setTime((int)$baseStart->format('H'), (int)$baseStart->format('i'));
            $target = $this->nthWeekdayOfMonth($monthStart, $weekday, $week);
            return $target?->setTime((int)$baseStart->format('H'), (int)$baseStart->format('i'));
        }

        if ($mode === 'julian') {
            $day = max(1, min(366, (int)($event['recurrence_year_julian'] ?? $baseStart->format('z') + 1)));
            $dt = (new DateTimeImmutable())->setDate($year, 1, 1)->setTime((int)$baseStart->format('H'), (int)$baseStart->format('i'));
            return $dt->add(new DateInterval('P' . ($day - 1) . 'D'));
        }

        // default date mode
        $month = max(1, min(12, (int)($event['recurrence_year_month'] ?? (int)$baseStart->format('m'))));
        $day = max(1, min(31, (int)($event['recurrence_year_day'] ?? (int)$baseStart->format('d'))));
        $candidate = (new DateTimeImmutable())->setDate($year, $month, 1)->setTime((int)$baseStart->format('H'), (int)$baseStart->format('i'));
        $lastDay = (int)$candidate->format('t');
        $day = min($day, $lastDay);
        return $candidate->setDate($year, $month, $day);
    }

    private function formatOccurrence(array $event, DateTimeImmutable $start, DateTimeImmutable $end): array
    {
        return [
            'id' => $event['id'],
            'title' => $event['title'],
            'start' => $start->format(DateTimeInterface::ATOM),
            'end' => $end->format(DateTimeInterface::ATOM),
            'allDay' => (bool)$event['all_day'],
            'visibility' => $event['visibility'],
            'recurrence_type' => $event['recurrence_type'],
            'category' => [
                'id' => $event['category_id'],
                'name' => $event['category_name'],
                'color' => $event['category_color'],
            ],
            'meta' => [
                'location' => $event['location'],
                'description' => $event['description'],
            ],
        ];
    }

    private function canSeePrivateDetails(): bool
    {
        $user = $this->auth->currentUser();
        if (!$user) {
            return false;
        }
        $roles = array_map('strtolower', $this->auth->getUserRoles((int)$user['id']));
        return in_array('administrator', $roles, true)
            || in_array('pastor', $roles, true)
            || in_array('secretary', $roles, true);
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $value), '-'));
        return $slug ?: uniqid('category_', false);
    }

    private function sanitizeColor(string $color): string
    {
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            return strtolower($color);
        }
        return '#0d6efd';
    }

    private function ensureExceptionTable(): void
    {
        $this->pdo->exec("
            CREATE TABLE IF NOT EXISTS calendar_event_exceptions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                event_id BIGINT UNSIGNED NOT NULL,
                occurrence_start DATETIME NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_event_occurrence (event_id, occurrence_start),
                KEY idx_event_occurrence_event (event_id),
                CONSTRAINT fk_calendar_event_exceptions_event
                    FOREIGN KEY (event_id) REFERENCES calendar_events(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    }

    public function addException(int $eventId, DateTimeInterface $occurrenceStart): void
    {
        $this->ensureExceptionTable();
        $stmt = $this->pdo->prepare("
            INSERT IGNORE INTO calendar_event_exceptions (event_id, occurrence_start)
            VALUES (:event, :start)
        ");
        $stmt->execute([
            'event' => $eventId,
            'start' => $occurrenceStart->format('Y-m-d H:i:s'),
        ]);
    }

    private function loadExceptions(array $eventIds): array
    {
        if (empty($eventIds)) {
            return [];
        }
        $this->ensureExceptionTable();
        $uniqueIds = array_values(array_unique(array_map('intval', $eventIds)));
        $holders = [];
        $params = [];
        foreach ($uniqueIds as $idx => $eventId) {
            $key = 'id_' . $idx;
            $holders[] = ':' . $key;
            $params[$key] = $eventId;
        }
        $sql = 'SELECT event_id, occurrence_start FROM calendar_event_exceptions WHERE event_id IN (' . implode(',', $holders) . ')';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $map = [];
        foreach ($rows as $row) {
            $eventId = (int)$row['event_id'];
            $start = (string)$row['occurrence_start'];
            if (!isset($map[$eventId])) {
                $map[$eventId] = [];
            }
            $map[$eventId][$start] = true;
        }
        return $map;
    }

    private function isExcluded(DateTimeImmutable $start, array $exclusions): bool
    {
        return isset($exclusions[$start->format('Y-m-d H:i:s')]);
    }
}
