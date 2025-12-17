<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for KeeperService.
 */
namespace App\Services;

use PDO;
use DateTimeImmutable;

class KeeperService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function currentAndFuture(): array
    {
        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        $stmt = $this->pdo->prepare("
            SELECT * FROM keeper_weeks
            WHERE week_end_date >= :today
            ORDER BY week_start_date ASC
        ");
        $stmt->execute(['today' => $today]);
        return $this->attachAssignments($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function historical(): array
    {
        $today = (new DateTimeImmutable('today'))->format('Y-m-d');
        $stmt = $this->pdo->prepare("
            SELECT * FROM keeper_weeks
            WHERE week_end_date < :today
            ORDER BY week_start_date DESC
            LIMIT 20
        ");
        $stmt->execute(['today' => $today]);
        return $this->attachAssignments($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function createWeek(array $payload): int
    {
        $data = $this->validateWeek($payload);
        $stmt = $this->pdo->prepare("
            INSERT INTO keeper_weeks (week_start_date, week_end_date, notes, team)
            VALUES (:start, :end, :notes, :team)
        ");
        $stmt->execute([
            'start' => $data['start'],
            'end' => $data['end'],
            'notes' => $data['notes'],
            'team' => $data['team'],
        ]);
        $weekId = (int)$this->pdo->lastInsertId();
        $this->seedDefaultAssignments($weekId);
        return $weekId;
    }

    public function updateWeek(int $id, array $payload): void
    {
        $data = $this->validateWeek($payload);
        $stmt = $this->pdo->prepare("
            UPDATE keeper_weeks
               SET week_start_date = :start,
                   week_end_date = :end,
                   notes = :notes,
                   team = :team
             WHERE id = :id
        ");
        $stmt->execute([
            'start' => $data['start'],
            'end' => $data['end'],
            'notes' => $data['notes'],
            'team' => $data['team'],
            'id' => $id,
        ]);
    }

    public function deleteWeek(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM keeper_weeks WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function duplicateWeek(int $sourceId, string $newStartDate, ?string $newEndDate = null): int
    {
        $stmt = $this->pdo->prepare("SELECT * FROM keeper_weeks WHERE id = :id");
        $stmt->execute(['id' => $sourceId]);
        $source = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$source) {
            throw new \RuntimeException('Week not found.');
        }

        $assignStmt = $this->pdo->prepare("SELECT position_title, person_name FROM keeper_assignments WHERE week_id = :id");
        $assignStmt->execute(['id' => $sourceId]);
        $assignments = $assignStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $data = $this->validateWeek([
            'week_start_date' => $newStartDate,
            'week_end_date' => $newEndDate ?? '',
            'notes' => $source['notes'] ?? '',
            'team' => $source['team'] ?? '',
        ]);

        $stmtInsert = $this->pdo->prepare("
            INSERT INTO keeper_weeks (week_start_date, week_end_date, notes, team)
            VALUES (:start, :end, :notes, :team)
        ");
        $stmtInsert->execute([
            'start' => $data['start'],
            'end' => $data['end'],
            'notes' => $data['notes'],
            'team' => $data['team'],
        ]);
        $newWeekId = (int)$this->pdo->lastInsertId();

        if (!empty($assignments)) {
            $stmtAssign = $this->pdo->prepare("
                INSERT INTO keeper_assignments (week_id, position_title, person_name)
                VALUES (:week, :position, :person)
            ");
            foreach ($assignments as $assignment) {
                $stmtAssign->execute([
                    'week' => $newWeekId,
                    'position' => $assignment['position_title'],
                    'person' => $assignment['person_name'],
                ]);
            }
        }

        return $newWeekId;
    }

    public function addAssignment(array $payload): int
    {
        $data = $this->validateAssignment($payload);
        $stmt = $this->pdo->prepare("
            INSERT INTO keeper_assignments (week_id, position_title, person_name)
            VALUES (:week, :position, :person)
        ");
        $stmt->execute([
            'week' => $data['week_id'],
            'position' => $data['position'],
            'person' => $data['person'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateAssignment(int $id, array $payload): void
    {
        $data = $this->validateAssignment($payload);
        $stmt = $this->pdo->prepare("
            UPDATE keeper_assignments
               SET week_id = :week,
                   position_title = :position,
                   person_name = :person
             WHERE id = :id
        ");
        $stmt->execute([
            'week' => $data['week_id'],
            'position' => $data['position'],
            'person' => $data['person'],
            'id' => $id,
        ]);
    }

    public function deleteAssignment(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM keeper_assignments WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function defaultPositions(): array
    {
        $stmt = $this->pdo->query("SELECT * FROM keeper_default_positions ORDER BY sort_order ASC, id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function addDefaultPosition(array $payload): void
    {
        $data = $this->validateDefault($payload);
        $stmt = $this->pdo->prepare("
            INSERT INTO keeper_default_positions (position_title, sort_order)
            VALUES (:title, :sort)
        ");
        $stmt->execute($data);
    }

    public function updateDefaultPosition(int $id, array $payload): void
    {
        $data = $this->validateDefault($payload);
        $stmt = $this->pdo->prepare("
            UPDATE keeper_default_positions
               SET position_title = :title,
                   sort_order = :sort
             WHERE id = :id
        ");
        $stmt->execute($data + ['id' => $id]);
    }

    public function deleteDefaultPosition(int $id): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM keeper_default_positions WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    private function attachAssignments(array $weeks): array
    {
        if (empty($weeks)) {
            return [];
        }

        $ids = array_column($weeks, 'id');
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("
            SELECT * FROM keeper_assignments
            WHERE week_id IN ($in)
            ORDER BY position_title ASC
        ");
        $stmt->execute($ids);
        $assignments = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $assignments[$row['week_id']][] = $row;
        }
        foreach ($weeks as &$week) {
            $week['assignments'] = $assignments[$week['id']] ?? [];
        }
        return $weeks;
    }

    private function seedDefaultAssignments(int $weekId): void
    {
        $defaults = $this->defaultPositions();
        if (empty($defaults)) {
            return;
        }
        $stmt = $this->pdo->prepare("
            INSERT INTO keeper_assignments (week_id, position_title, person_name)
            VALUES (:week, :position, '')
        ");
        foreach ($defaults as $default) {
            $stmt->execute([
                'week' => $weekId,
                'position' => $default['position_title'],
            ]);
        }
    }

    private function validateWeek(array $payload): array
    {
        $start = trim((string)($payload['week_start_date'] ?? ''));
        $end = trim((string)($payload['week_end_date'] ?? ''));
        $notes = trim((string)($payload['notes'] ?? ''));
        $team = trim((string)($payload['team'] ?? ''));

        $validTeams = ['Team 1', 'Team 2', 'Team 3', 'Team 4', 'Team 5', 'Special'];

        if ($start === '') {
            throw new \InvalidArgumentException('Week start date is required.');
        }
        if ($end === '') {
            $end = (new DateTimeImmutable($start))->modify('+6 days')->format('Y-m-d');
        }
        if ($end < $start) {
            throw new \InvalidArgumentException('End date must be after start date.');
        }
        if ($team === '' || !in_array($team, $validTeams, true)) {
            throw new \InvalidArgumentException('Team selection is required.');
        }

        return [
            'start' => $start,
            'end' => $end,
            'notes' => $notes ?: null,
            'team' => $team,
        ];
    }

    private function validateAssignment(array $payload): array
    {
        $weekId = (int)($payload['week_id'] ?? 0);
        $position = trim((string)($payload['position_title'] ?? ''));
        $person = trim((string)($payload['person_name'] ?? ''));

        if ($weekId <= 0) {
            throw new \InvalidArgumentException('Week is required.');
        }
        if ($position === '' || $person === '') {
            throw new \InvalidArgumentException('Position and person are required.');
        }

        return [
            'week_id' => $weekId,
            'position' => $position,
            'person' => $person,
        ];
    }

    private function validateDefault(array $payload): array
    {
        $title = trim((string)($payload['position_title'] ?? ''));
        $sort = (int)($payload['sort_order'] ?? 0);
        if ($title === '') {
            throw new \InvalidArgumentException('Position title is required.');
        }
        if ($sort < 0) {
            $sort = 0;
        }
        return [
            'title' => $title,
            'sort' => $sort,
        ];
    }
}
