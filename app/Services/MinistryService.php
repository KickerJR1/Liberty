<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for MinistryService.
 */
namespace App\Services;

use PDO;

class MinistryService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function listAll(bool $onlyActive = true): array
    {
        $sql = "
            SELECT *
            FROM ministries
            WHERE deleted_at IS NULL
        ";

        if ($onlyActive) {
            $sql .= " AND is_active = 1";
        }

        $sql .= " ORDER BY sort_order ASC, name ASC";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM ministries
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
            INSERT INTO ministries (name, leader_name, description, logo_path, sort_order, is_active, created_by, updated_by)
            VALUES (:name, :leader_name, :description, :logo_path, :sort_order, :is_active, :user_id, :user_id)
        ");
        $stmt->execute([
            'name' => $data['name'],
            'leader_name' => $data['leader_name'],
            'description' => $data['description'],
            'logo_path' => $data['logo_path'],
            'sort_order' => $data['sort_order'],
            'is_active' => $data['is_active'],
            'user_id' => $userId ?: null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $payload, int $userId): void
    {
        $record = $this->find($id);
        if (!$record) {
            throw new \RuntimeException('Ministry not found.');
        }

        $data = $this->validatePayload($payload);

        $stmt = $this->pdo->prepare("
            UPDATE ministries
            SET name = :name,
                leader_name = :leader_name,
                description = :description,
                logo_path = :logo_path,
                sort_order = :sort_order,
                is_active = :is_active,
                updated_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'name' => $data['name'],
            'leader_name' => $data['leader_name'],
            'description' => $data['description'],
            'logo_path' => $data['logo_path'],
            'sort_order' => $data['sort_order'],
            'is_active' => $data['is_active'],
            'user_id' => $userId ?: null,
            'id' => $id,
        ]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE ministries
            SET deleted_at = NOW(),
                is_active = 0,
                updated_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId ?: null,
        ]);
    }

    public function reorder(array $orderedIds): void
    {
        if (empty($orderedIds)) {
            return;
        }
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare("UPDATE ministries SET sort_order = :sort WHERE id = :id AND deleted_at IS NULL");
            $position = 0;
            foreach ($orderedIds as $id) {
                $id = (int)$id;
                if ($id <= 0) {
                    continue;
                }
                $stmt->execute([
                    'sort' => $position,
                    'id' => $id,
                ]);
                $position++;
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function validatePayload(array $payload): array
    {
        $name = trim((string)($payload['name'] ?? ''));
        $leader = trim((string)($payload['leader_name'] ?? ''));
        $description = trim((string)($payload['description'] ?? ''));
        $sortOrder = (int)($payload['sort_order'] ?? 0);
        $isActive = !empty($payload['is_active']) ? 1 : 0;

        if ($name === '') {
            throw new \InvalidArgumentException('Please provide a ministry name.');
        }
        if ($leader === '') {
            throw new \InvalidArgumentException('Please provide the leader\'s name.');
        }
        if ($description === '') {
            throw new \InvalidArgumentException('Please enter a short description.');
        }

        if ($sortOrder < 0) {
            $sortOrder = 0;
        }

        $logoPath = trim((string)($payload['logo_path'] ?? ''));

        return [
            'name' => $name,
            'leader_name' => $leader,
            'description' => $description,
            'logo_path' => $logoPath !== '' ? $logoPath : null,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ];
    }
}
