<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for PrayerRequestService.
 */
namespace App\Services;

use PDO;

class PrayerRequestService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(array $payload): int
    {
        $data = $this->validate($payload);

        $stmt = $this->pdo->prepare("
            INSERT INTO prayer_requests (requester_name, requester_email, requester_phone, request_text, acknowledged)
            VALUES (:name, :email, :phone, :text, 0)
        ");
        $stmt->execute([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'text' => $data['text'],
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function pending(): array
    {
        return $this->fetchByStatus(false);
    }

    public function acknowledged(): array
    {
        return $this->fetchByStatus(true);
    }

    /**
     * Export helper for active/inactive/all.
     *
     * @return array<int,array<string,mixed>>
     */
    public function exportSet(string $scope): array
    {
        $scope = strtolower($scope);
        $sql = "
            SELECT pr.requester_name,
                   pr.requester_email,
                   pr.requester_phone,
                   pr.created_at,
                   pr.request_text,
                   pr.acknowledged
            FROM prayer_requests pr
        ";
        $params = [];
        if ($scope === 'active') {
            $sql .= " WHERE pr.acknowledged = 0";
        } elseif ($scope === 'inactive') {
            $sql .= " WHERE pr.acknowledged = 1";
        }
        $sql .= " ORDER BY pr.created_at DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function acknowledge(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE prayer_requests
               SET acknowledged = 1,
                   acknowledged_at = NOW(),
                   acknowledged_by = :uid
             WHERE id = :id
             LIMIT 1
        ");
        $stmt->execute([
            'uid' => $userId,
            'id' => $id,
        ]);
    }

    private function fetchByStatus(bool $acknowledged): array
    {
        $stmt = $this->pdo->prepare("
            SELECT pr.*, u.username AS acknowledged_user
            FROM prayer_requests pr
            LEFT JOIN users u ON u.id = pr.acknowledged_by
            WHERE pr.acknowledged = :ack
            ORDER BY pr.created_at DESC
        ");
        $stmt->execute(['ack' => $acknowledged ? 1 : 0]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function validate(array $payload): array
    {
        $name = trim((string)($payload['name'] ?? ''));
        $email = trim((string)($payload['email'] ?? ''));
        $phone = trim((string)($payload['phone'] ?? ''));
        $text = trim((string)($payload['request'] ?? ''));

        if ($name === '') {
            throw new \InvalidArgumentException('Name is required.');
        }
        if ($text === '') {
            throw new \InvalidArgumentException('Prayer request cannot be empty.');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Please enter a valid email address.');
        }

        return [
            'name' => $name,
            'email' => $email ?: null,
            'phone' => $phone ?: null,
            'text' => $text,
        ];
    }
}
