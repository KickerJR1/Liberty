<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for PhotoAlbumService.
 */
namespace App\Services;

use PDO;

class PhotoAlbumService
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
            FROM photo_albums
            WHERE deleted_at IS NULL
        ";
        if ($onlyActive) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY title ASC, id ASC";

        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM photo_albums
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
            INSERT INTO photo_albums (title, description, is_active, created_by, updated_by)
            VALUES (:title, :description, :is_active, :user_id, :user_id)
        ");
        $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'is_active' => $data['is_active'],
            'user_id' => $userId ?: null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $payload, int $userId): void
    {
        $record = $this->find($id);
        if (!$record) {
            throw new \RuntimeException('Album not found.');
        }

        $data = $this->validatePayload($payload);
        $stmt = $this->pdo->prepare("
            UPDATE photo_albums
            SET title = :title,
                description = :description,
                is_active = :is_active,
                updated_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'is_active' => $data['is_active'],
            'user_id' => $userId ?: null,
            'id' => $id,
        ]);
    }

    public function delete(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE photo_albums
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

    private function validatePayload(array $payload): array
    {
        $title = trim((string)($payload['title'] ?? ''));
        $description = trim((string)($payload['description'] ?? ''));
        $isActive = !empty($payload['is_active']) ? 1 : 0;

        if ($title === '') {
            throw new \InvalidArgumentException('Please provide an album title.');
        }

        return [
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'is_active' => $isActive,
        ];
    }
}
