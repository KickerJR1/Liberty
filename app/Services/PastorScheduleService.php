<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for PastorScheduleService.
 */
namespace App\Services;

use PDO;

class PastorScheduleService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function pastors(): array
    {
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.username, u.email
            FROM users u
            INNER JOIN user_roles ur ON ur.user_id = u.id
            INNER JOIN roles r ON r.id = ur.role_id
            WHERE LOWER(r.name) = 'pastor'
              AND LOWER(u.username) <> 'admin'
            GROUP BY u.id, u.username, u.email
            ORDER BY u.username
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function pastor(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT u.id, u.username, u.email
            FROM users u
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function weeklyHours(int $pastorId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, day_of_week, start_time, end_time
            FROM pastor_office_hours
            WHERE pastor_id = :pid AND effective_date IS NULL
            ORDER BY day_of_week, start_time
        ");
        $stmt->execute(['pid' => $pastorId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $byDay = [];
        foreach ($rows as $row) {
            $day = (int)$row['day_of_week'];
            $byDay[$day][] = [
                'id' => (int)$row['id'],
                'start_time' => $row['start_time'],
                'end_time' => $row['end_time'],
            ];
        }
        return $byDay;
    }

    public function dateOverrides(int $pastorId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, effective_date, start_time, end_time
            FROM pastor_office_hours
            WHERE pastor_id = :pid AND effective_date IS NOT NULL
            ORDER BY effective_date, start_time
        ");
        $stmt->execute(['pid' => $pastorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function availableSlots(int $pastorId, string $date, int $intervalMinutes = 30): array
    {
        $timestamp = strtotime($date . ' 00:00:00');
        if ($timestamp === false) {
            return [];
        }
        $dayOfWeek = (int)date('w', $timestamp); // 0 Sunday
        $overrides = $this->dateOverrides($pastorId);
        $overrideSlots = array_values(array_filter($overrides, static function ($row) use ($date) {
            return $row['effective_date'] === $date;
        }));

        $useSlots = [];
        if (!empty($overrideSlots)) {
            foreach ($overrideSlots as $row) {
                $useSlots[] = ['start_time' => $row['start_time'], 'end_time' => $row['end_time']];
            }
        } else {
            $weekly = $this->weeklyHours($pastorId);
            $useSlots = $weekly[$dayOfWeek] ?? [];
        }

        if (empty($useSlots)) {
            return [];
        }

        // Blockouts
        $blockStmt = $this->pdo->prepare("SELECT 1 FROM pastor_office_blockouts WHERE pastor_id = :pid AND block_date = :d LIMIT 1");
        $blockStmt->execute(['pid' => $pastorId, 'd' => $date]);
        if ($blockStmt->fetchColumn()) {
            return [];
        }

        // Existing appointments (pending/accepted/suggested)
        $apptStmt = $this->pdo->prepare("
            SELECT requested_time, suggested_time, status
            FROM pastor_appointments
            WHERE pastor_id = :pid
              AND DATE(requested_time) = :d
              AND status IN ('pending','accepted','suggested')
        ");
        $apptStmt->execute(['pid' => $pastorId, 'd' => $date]);
        $existing = $apptStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $occupied = [];
        foreach ($existing as $row) {
            $occ = strtotime($row['requested_time']);
            if ($occ !== false) {
                $occupied[] = date('Y-m-d H:i', $occ);
            }
            if (!empty($row['suggested_time'])) {
                $occ2 = strtotime($row['suggested_time']);
                if ($occ2 !== false) {
                    $occupied[] = date('Y-m-d H:i', $occ2);
                }
            }
        }

        $slots = [];
        $interval = max(5, $intervalMinutes) * 60;
        foreach ($useSlots as $slot) {
            $startTs = strtotime($date . ' ' . $slot['start_time']);
            $endTs = strtotime($date . ' ' . $slot['end_time']);
            if ($startTs === false || $endTs === false || $startTs >= $endTs) {
                continue;
            }
            for ($t = $startTs; $t + $interval <= $endTs; $t += $interval) {
                $label = date('H:i', $t);
                $fullKey = date('Y-m-d H:i', $t);
                if (!in_array($fullKey, $occupied, true)) {
                    $slots[] = $label;
                }
            }
        }

        sort($slots);
        return $slots;
    }

    public function createAppointment(int $requesterId, int $pastorId, string $topic, string $date, string $time): int
    {
        $dt = "{$date} {$time}:00";
        $stmt = $this->pdo->prepare("
            INSERT INTO pastor_appointments (requester_id, pastor_id, topic, requested_time, pastor_seen)
            VALUES (:req, :pid, :topic, :dt, 0)
        ");
        $stmt->execute([
            'req' => $requesterId,
            'pid' => $pastorId,
            'topic' => $topic,
            'dt' => $dt,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function markPastorSeen(int $pastorId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE pastor_appointments
            SET pastor_seen = 1
            WHERE pastor_id = :pid AND pastor_seen = 0
        ");
        $stmt->execute(['pid' => $pastorId]);
    }

    public function appointmentsForCalendar(int $pastorId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT a.id,
                   a.requester_id,
                   a.topic,
                   a.requested_time,
                   a.status,
                   a.suggested_time,
                   a.reply_message,
                   a.suggested_time,
                   a.requester_notified_at,
                   u.username AS requester_name,
                   u.email AS requester_email
            FROM pastor_appointments a
            LEFT JOIN users u ON u.id = a.requester_id
            WHERE a.pastor_id = :pid
            ORDER BY a.requested_time DESC
        ");
        $stmt->execute(['pid' => $pastorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function findAppointment(int $id, int $pastorId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT a.*, u.username AS requester_name, u.email AS requester_email
            FROM pastor_appointments a
            LEFT JOIN users u ON u.id = a.requester_id
            WHERE a.id = :id AND a.pastor_id = :pid
            LIMIT 1
        ");
        $stmt->execute(['id' => $id, 'pid' => $pastorId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateStatus(int $appointmentId, string $status, ?string $reply = null, ?string $suggested = null): void
    {
        $allowed = ['pending','accepted','denied','suggested','deleted'];
        if (!in_array($status, $allowed, true)) {
            $status = 'pending';
        }
        $token = null;
        $tokenExpires = null;
        $responseStatus = 'none';
        $responseAt = null;
        if ($status === 'suggested') {
            $token = $this->generateResponseToken();
            $tokenExpires = date('Y-m-d H:i:s', strtotime('+5 days'));
            $responseStatus = 'pending';
        }
        $stmt = $this->pdo->prepare("
            UPDATE pastor_appointments
            SET status = :status,
                reply_message = :reply,
                suggested_time = :suggested,
                pastor_seen = 1,
                requester_notified_at = NOW(),
                requester_response_token = :token,
                requester_response_token_expires = :token_expires,
                requester_response_status = :response_status,
                requester_response_at = :response_at
            WHERE id = :id
        ");
        $stmt->execute([
            'status' => $status,
            'reply' => $reply,
            'suggested' => $suggested,
            'token' => $token,
            'token_expires' => $tokenExpires,
            'response_status' => $responseStatus,
            'response_at' => $responseAt,
            'id' => $appointmentId,
        ]);
    }

    public function unacceptedAppointments(int $pastorId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT a.*, u.username AS requester_name, u.email AS requester_email
            FROM pastor_appointments a
            LEFT JOIN users u ON u.id = a.requester_id
            WHERE a.pastor_id = :pid AND a.status = 'pending'
            ORDER BY a.requested_time ASC
        ");
        $stmt->execute(['pid' => $pastorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function pendingCount(int $pastorId): int
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM pastor_appointments
            WHERE pastor_id = :pid AND status = 'pending'
        ");
        $stmt->execute(['pid' => $pastorId]);
        return (int)$stmt->fetchColumn();
    }

    public function blockouts(int $pastorId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, block_date, reason
            FROM pastor_office_blockouts
            WHERE pastor_id = :pid
            ORDER BY block_date ASC
        ");
        $stmt->execute(['pid' => $pastorId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function replaceWeeklyHours(int $pastorId, array $hours): void
    {
        $this->pdo->beginTransaction();
        $this->pdo->prepare("DELETE FROM pastor_office_hours WHERE pastor_id = :pid AND effective_date IS NULL")
            ->execute(['pid' => $pastorId]);

        $insert = $this->pdo->prepare("
            INSERT INTO pastor_office_hours (pastor_id, day_of_week, start_time, end_time)
            VALUES (:pid, :dow, :start, :end)
        ");
        foreach ($hours as $day => $slots) {
            foreach ($slots as $slot) {
                $insert->execute([
                    'pid' => $pastorId,
                    'dow' => $day,
                    'start' => $slot['start_time'],
                    'end' => $slot['end_time'],
                ]);
            }
        }
        $this->pdo->commit();
    }

    public function addDateOverride(int $pastorId, string $date, string $start, string $end): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO pastor_office_hours (pastor_id, day_of_week, start_time, end_time, effective_date)
            VALUES (:pid, DAYOFWEEK(:date) - 1, :start, :end, :date)
        ");
        $stmt->execute([
            'pid' => $pastorId,
            'date' => $date,
            'start' => $start,
            'end' => $end,
        ]);
    }

    public function deleteOverride(int $id, int $pastorId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM pastor_office_hours WHERE id = :id AND pastor_id = :pid AND effective_date IS NOT NULL");
        $stmt->execute(['id' => $id, 'pid' => $pastorId]);
    }

    public function addBlockout(int $pastorId, string $startDate, string $endDate = null, string $reason = null): void
    {
        $start = $startDate;
        $end = $endDate ?: $startDate;
        $startTs = strtotime($start);
        $endTs = strtotime($end);
        if ($startTs === false || $endTs === false) {
            throw new \InvalidArgumentException('Invalid date range.');
        }
        if ($endTs < $startTs) {
            throw new \InvalidArgumentException('End date must be the same as or after the start date.');
        }
        $stmt = $this->pdo->prepare("
            INSERT INTO pastor_office_blockouts (pastor_id, block_date, reason)
            VALUES (:pid, :date, :reason)
            ON DUPLICATE KEY UPDATE reason = VALUES(reason)
        ");
        for ($d = $startTs; $d <= $endTs; $d = strtotime('+1 day', $d)) {
            $stmt->execute([
                'pid' => $pastorId,
                'date' => date('Y-m-d', $d),
                'reason' => $reason,
            ]);
        }
    }

    public function deleteBlockout(int $id, int $pastorId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM pastor_office_blockouts WHERE id = :id AND pastor_id = :pid");
        $stmt->execute(['id' => $id, 'pid' => $pastorId]);
    }

    public function findByResponseToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }
        $stmt = $this->pdo->prepare("
            SELECT a.*, u.username AS requester_name, u.email AS requester_email,
                   p.username AS pastor_name, p.email AS pastor_email
            FROM pastor_appointments a
            LEFT JOIN users u ON u.id = a.requester_id
            LEFT JOIN users p ON p.id = a.pastor_id
            WHERE a.requester_response_token = :token
              AND a.requester_response_token IS NOT NULL
              AND a.status = 'suggested'
              AND (a.requester_response_token_expires IS NULL OR a.requester_response_token_expires >= NOW())
            LIMIT 1
        ");
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function recordRequesterDecision(int $appointmentId, bool $accepted): bool
    {
        if ($accepted) {
            $stmt = $this->pdo->prepare("
                UPDATE pastor_appointments
                SET status = 'accepted',
                    requested_time = COALESCE(suggested_time, requested_time),
                    suggested_time = NULL,
                    requester_response_status = 'accepted',
                    requester_response_at = NOW(),
                    requester_response_token = NULL,
                    requester_response_token_expires = NULL
                WHERE id = :id AND status = 'suggested'
            ");
        } else {
            $stmt = $this->pdo->prepare("
                UPDATE pastor_appointments
                SET status = 'pending',
                    suggested_time = NULL,
                    requester_response_status = 'declined',
                    requester_response_at = NOW(),
                    requester_response_token = NULL,
                    requester_response_token_expires = NULL,
                    pastor_seen = 0
                WHERE id = :id AND status = 'suggested'
            ");
        }
        $stmt->execute(['id' => $appointmentId]);
        return $stmt->rowCount() > 0;
    }

    private function generateResponseToken(): string
    {
        try {
            return bin2hex(random_bytes(32));
        } catch (\Throwable $e) {
            $fallback = openssl_random_pseudo_bytes(32);
            if ($fallback !== false) {
                return bin2hex($fallback);
            }
            return bin2hex(random_bytes(16));
        }
    }
}
