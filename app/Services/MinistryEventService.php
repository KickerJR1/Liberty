<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for MinistryEventService.
 */
namespace App\Services;

use DateInterval;
use DateTimeImmutable;
use PDO;

class MinistryEventService
{
    private PDO $pdo;
    private ?int $ministryCategoryId = null;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function autoHidePastEvents(): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE ministry_events
            SET is_hidden = 1,
                updated_at = NOW()
            WHERE is_hidden = 0
              AND deleted_at IS NULL
              AND event_date < NOW()
        ");
        $stmt->execute();
    }

    public function upcomingEventsByMinistry(array $ministryIds): array
    {
        if (empty($ministryIds)) {
            return [];
        }

        $this->autoHidePastEvents();

        $placeholders = implode(',', array_fill(0, count($ministryIds), '?'));
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM ministry_events
            WHERE ministry_id IN ($placeholders)
              AND deleted_at IS NULL
              AND is_hidden = 0
            ORDER BY event_date ASC
        ");
        $stmt->execute(array_values($ministryIds));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['ministry_id']][] = $row;
        }
        return $grouped;
    }

    public function hiddenEvents(): array
    {
        $this->autoHidePastEvents();
        $stmt = $this->pdo->prepare("
            SELECT me.*, m.name AS ministry_name
            FROM ministry_events me
            INNER JOIN ministries m ON m.id = me.ministry_id
            WHERE me.deleted_at IS NULL
              AND me.is_hidden = 1
            ORDER BY me.event_date DESC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function visibleEvents(): array
    {
        $this->autoHidePastEvents();
        $stmt = $this->pdo->prepare("
            SELECT me.*, m.name AS ministry_name
            FROM ministry_events me
            INNER JOIN ministries m ON m.id = me.ministry_id
            WHERE me.deleted_at IS NULL
              AND me.is_hidden = 0
            ORDER BY me.event_date ASC
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM ministry_events
            WHERE id = :id AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $payload, int $userId): int
    {
        $data = $this->validatePayload($payload);

        $stmt = $this->pdo->prepare("
            INSERT INTO ministry_events (
                ministry_id, calendar_event_id, event_title, event_details, event_date,
                image_path, is_hidden, created_by, updated_by
            ) VALUES (
                :ministry_id, NULL, :event_title, :event_details, :event_date,
                :image_path, :is_hidden, :user_id, :user_id
            )
        ");
        $stmt->execute([
            'ministry_id' => $data['ministry_id'],
            'event_title' => $data['event_title'],
            'event_details' => $data['event_details'],
            'event_date' => $data['event_date'],
            'image_path' => $data['image_path'],
            'is_hidden' => $data['is_hidden'],
            'user_id' => $userId ?: null,
        ]);

        $ministryEventId = (int)$this->pdo->lastInsertId();
        $calendarId = $this->createCalendarEventFromMinistryEvent(array_merge($data, [
            'id' => $ministryEventId,
        ]), $userId);

        $this->pdo->prepare("
            UPDATE ministry_events
            SET calendar_event_id = :calendar_id
            WHERE id = :id
        ")->execute([
            'calendar_id' => $calendarId,
            'id' => $ministryEventId,
        ]);

        return $ministryEventId;
    }

    public function update(int $id, array $payload, int $userId): void
    {
        $record = $this->find($id);
        if (!$record) {
            throw new \RuntimeException('Event not found.');
        }

        $data = $this->validatePayload($payload);
        $stmt = $this->pdo->prepare("
            UPDATE ministry_events
            SET ministry_id = :ministry_id,
                event_title = :event_title,
                event_details = :event_details,
                event_date = :event_date,
                image_path = :image_path,
                is_hidden = :is_hidden,
                updated_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'ministry_id' => $data['ministry_id'],
            'event_title' => $data['event_title'],
            'event_details' => $data['event_details'],
            'event_date' => $data['event_date'],
            'image_path' => $data['image_path'],
            'is_hidden' => $data['is_hidden'],
            'user_id' => $userId ?: null,
            'id' => $id,
        ]);

        $this->syncCalendarEvent($record, array_merge($data, ['id' => $id]), $userId);
    }

    public function delete(int $id, int $userId): void
    {
        $record = $this->find($id);
        if (!$record) {
            return;
        }

        $stmt = $this->pdo->prepare("
            UPDATE ministry_events
            SET deleted_at = NOW(),
                updated_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId ?: null,
        ]);

        if (!empty($record['calendar_event_id'])) {
            $this->deleteCalendarEvent((int)$record['calendar_event_id'], $userId);
        }
    }

    public function setHidden(int $id, bool $hidden, int $userId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE ministry_events
            SET is_hidden = :hidden,
                updated_by = :user_id,
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'id' => $id,
            'hidden' => $hidden ? 1 : 0,
            'user_id' => $userId ?: null,
        ]);
    }

    private function validatePayload(array $payload): array
    {
        $ministryId = (int)($payload['ministry_id'] ?? 0);
        $title = trim((string)($payload['event_title'] ?? ''));
        $details = trim((string)($payload['event_details'] ?? ''));
        $eventDateRaw = trim((string)($payload['event_date'] ?? ''));
        $imagePath = trim((string)($payload['image_path'] ?? ''));
        $isHidden = !empty($payload['is_hidden']) ? 1 : 0;

        if ($ministryId <= 0) {
            throw new \InvalidArgumentException('Please select a ministry.');
        }
        if ($title === '') {
            throw new \InvalidArgumentException('Please enter an event title.');
        }
        if ($details === '') {
            throw new \InvalidArgumentException('Please enter event details.');
        }
        if ($eventDateRaw === '') {
            throw new \InvalidArgumentException('Please choose an event date.');
        }

        try {
            $date = new DateTimeImmutable($eventDateRaw);
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException('Invalid event date provided.');
        }

        return [
            'ministry_id' => $ministryId,
            'event_title' => $title,
            'event_details' => $details,
            'event_date' => $date->format('Y-m-d H:i:s'),
            'image_path' => $imagePath ?: null,
            'is_hidden' => $isHidden,
        ];
    }

    private function createCalendarEventFromMinistryEvent(array $event, int $userId): int
    {
        $categoryId = $this->ministryCategoryId();
        $start = new DateTimeImmutable($event['event_date']);
        $end = $start->add(new DateInterval('PT1H'));

        $stmt = $this->pdo->prepare("
            INSERT INTO calendar_events (
                category_id, title, description, location,
                start_at, end_at, all_day, visibility,
                recurrence_type, recurrence_interval, recurrence_weekdays,
                recurrence_ends_on, recurrence_until, recurrence_count,
                created_by, updated_by
            )
            VALUES (
                :category_id, :title, :description, NULL,
                :start_at, :end_at, 0, 'public',
                'none', 1, NULL,
                'never', NULL, NULL,
                :user_id, :user_id
            )
        ");
        $stmt->execute([
            'category_id' => $categoryId,
            'title' => $event['event_title'],
            'description' => $event['event_details'],
            'start_at' => $start->format('Y-m-d H:i:s'),
            'end_at' => $end->format('Y-m-d H:i:s'),
            'user_id' => $userId ?: null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    private function syncCalendarEvent(array $original, array $event, int $userId): void
    {
        $calendarId = (int)($original['calendar_event_id'] ?? 0);
        if ($calendarId <= 0) {
            $calendarId = $this->createCalendarEventFromMinistryEvent($event, $userId);
            $this->pdo->prepare("
                UPDATE ministry_events
                SET calendar_event_id = :calendar_id
                WHERE id = :id
            ")->execute([
                'calendar_id' => $calendarId,
                'id' => $event['id'],
            ]);
            return;
        }

        $start = new DateTimeImmutable($event['event_date']);
        $end = $start->add(new DateInterval('PT1H'));

        $stmt = $this->pdo->prepare("
            UPDATE calendar_events
            SET category_id = :category_id,
                title = :title,
                description = :description,
                start_at = :start_at,
                end_at = :end_at,
                updated_by = :user_id,
                updated_at = NOW(),
                is_deleted = 0,
                deleted_at = NULL
            WHERE id = :calendar_id
        ");
        $stmt->execute([
            'category_id' => $this->ministryCategoryId(),
            'title' => $event['event_title'],
            'description' => $event['event_details'],
            'start_at' => $start->format('Y-m-d H:i:s'),
            'end_at' => $end->format('Y-m-d H:i:s'),
            'user_id' => $userId ?: null,
            'calendar_id' => $calendarId,
        ]);
    }

    private function deleteCalendarEvent(int $calendarEventId, int $userId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE calendar_events
            SET is_deleted = 1,
                deleted_at = NOW(),
                updated_by = :user_id
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $calendarEventId,
            'user_id' => $userId ?: null,
        ]);
    }

    private function ministryCategoryId(): int
    {
        if ($this->ministryCategoryId !== null) {
            return $this->ministryCategoryId;
        }

        $stmt = $this->pdo->prepare("
            SELECT id, deleted_at, is_active FROM calendar_categories
            WHERE slug = :slug
            LIMIT 1
        ");
        $stmt->execute(['slug' => 'ministries']);
        $category = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($category && empty($category['deleted_at'])) {
            if ((int)$category['is_active'] === 0) {
                $this->pdo->prepare("
                    UPDATE calendar_categories
                    SET is_active = 1, updated_at = NOW(), deleted_at = NULL
                    WHERE id = :id
                ")->execute(['id' => $category['id']]);
            }
            return $this->ministryCategoryId = (int)$category['id'];
        }

        if ($category && !empty($category['deleted_at'])) {
            $this->pdo->prepare("
                UPDATE calendar_categories
                SET deleted_at = NULL,
                    is_active = 1,
                    updated_at = NOW()
                WHERE id = :id
            ")->execute(['id' => $category['id']]);
            return $this->ministryCategoryId = (int)$category['id'];
        }

        $insert = $this->pdo->prepare("
            INSERT INTO calendar_categories (
                name, slug, description, color, default_visibility, is_active
            ) VALUES (
                :name, :slug, :description, :color, 'public', 1
            )
        ");
        $insert->execute([
            'name' => 'Ministries',
            'slug' => 'ministries',
            'description' => 'Events created from ministry highlights.',
            'color' => '#6f42c1',
        ]);

        return $this->ministryCategoryId = (int)$this->pdo->lastInsertId();
    }
}
