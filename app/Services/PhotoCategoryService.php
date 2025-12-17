<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for PhotoCategoryService.
 */
namespace App\Services;

use PDO;

class PhotoCategoryService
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
            FROM photo_categories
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
            FROM photo_categories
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
            INSERT INTO photo_categories (name, description, color_hex, sort_order, is_active, created_by, updated_by)
            VALUES (:name, :description, :color_hex, :sort_order, :is_active, :user_id, :user_id)
        ");
        $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'],
            'color_hex' => $data['color_hex'],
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
            throw new \RuntimeException('Category not found.');
        }

        $data = $this->validatePayload($payload);
        $stmt = $this->pdo->prepare("
            UPDATE photo_categories
            SET name = :name,
                description = :description,
                color_hex = :color_hex,
                sort_order = :sort_order,
                is_active = :is_active,
                updated_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'name' => $data['name'],
            'description' => $data['description'],
            'color_hex' => $data['color_hex'],
            'sort_order' => $data['sort_order'],
            'is_active' => $data['is_active'],
            'user_id' => $userId ?: null,
            'id' => $id,
        ]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE photo_categories
            SET deleted_at = NOW(),
                updated_by = :user_id,
                is_active = 0
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId ?: null,
        ]);
    }

    private function validatePayload(array $payload): array
    {
        $name = trim((string)($payload['name'] ?? ''));
        $description = trim((string)($payload['description'] ?? ''));
        $sortOrder = (int)($payload['sort_order'] ?? 0);
        $isActive = !empty($payload['is_active']) ? 1 : 0;
        $colorHex = $this->normalizeColor((string)($payload['color_hex'] ?? '#0d6efd'));

        if ($name === '') {
            throw new \InvalidArgumentException('Please enter a category name.');
        }
        if ($sortOrder < 0) {
            $sortOrder = 0;
        }

        return [
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'color_hex' => $colorHex,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ];
    }

    private function normalizeColor(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '#0d6efd';
        }

        if ($value[0] !== '#') {
            $value = '#' . $value;
        }

        if (!preg_match('/^#[0-9a-f]{6}$/i', $value)) {
            return '#0d6efd';
        }

        return strtolower($value);
    }
}
