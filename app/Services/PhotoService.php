<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for PhotoService.
 */
namespace App\Services;

use PDO;

class PhotoService
{
    private PDO $pdo;
    private PhotoStorageService $storage;

    public function __construct(PDO $pdo, ?PhotoStorageService $storage = null)
    {
        $this->pdo = $pdo;
        $this->storage = $storage ?? new PhotoStorageService();
    }

    public function listForGallery(?int $albumId = null, ?int $categoryId = null): array
    {
        $sql = "
            SELECT p.*, a.title AS album_title, c.name AS category_name, c.color_hex
            FROM photos p
            INNER JOIN photo_albums a ON a.id = p.album_id
            LEFT JOIN photo_categories c ON c.id = p.category_id AND c.deleted_at IS NULL
            WHERE p.deleted_at IS NULL
              AND a.deleted_at IS NULL
              AND p.is_active = 1
              AND a.is_active = 1
        ";
        $params = [];

        if ($albumId) {
            $sql .= " AND p.album_id = :album_id";
            $params['album_id'] = $albumId;
        }
        if ($categoryId) {
            $sql .= " AND p.category_id = :category_id";
            $params['category_id'] = $categoryId;
        }
        $sql .= " ORDER BY p.created_at DESC, p.id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function listForAdmin(array $filters = []): array
    {
        $sql = "
            SELECT p.*, a.title AS album_title, c.name AS category_name
            FROM photos p
            INNER JOIN photo_albums a ON a.id = p.album_id
            LEFT JOIN photo_categories c ON c.id = p.category_id
            WHERE p.deleted_at IS NULL
        ";
        $params = [];

        if (!empty($filters['album_id'])) {
            $sql .= " AND p.album_id = :album_id";
            $params['album_id'] = (int)$filters['album_id'];
        }
        if (!empty($filters['category_id'])) {
            $sql .= " AND p.category_id = :category_id";
            $params['category_id'] = (int)$filters['category_id'];
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $sql .= " AND p.is_active = :is_active";
            $params['is_active'] = (int)$filters['is_active'];
        }

        $sql .= " ORDER BY p.created_at DESC, p.id DESC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function countActiveByAlbum(): array
    {
        $stmt = $this->pdo->query("
            SELECT album_id, COUNT(*) AS total
            FROM photos
            WHERE deleted_at IS NULL AND is_active = 1
            GROUP BY album_id
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['album_id']] = (int)$row['total'];
        }
        return $map;
    }

    public function coverThumbnails(array $albumIds): array
    {
        $albumIds = array_values(array_filter(array_map('intval', $albumIds)));
        if (empty($albumIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($albumIds), '?'));
        $stmt = $this->pdo->prepare("
            SELECT album_id, thumbnail_path, optimized_path
            FROM photos
            WHERE deleted_at IS NULL
              AND is_active = 1
              AND album_id IN ($placeholders)
            ORDER BY created_at DESC, id DESC
        ");
        $stmt->execute($albumIds);
        $covers = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $albumId = (int)$row['album_id'];
            if (!isset($covers[$albumId])) {
                $covers[$albumId] = $row;
            }
        }
        return $covers;
    }

    public function create(array $payload, ?array $file, int $userId, bool $requireActiveTargets = true): int
    {
        if (!$file) {
            throw new \InvalidArgumentException('Please select an image to upload.');
        }

        $data = $this->validatePayload($payload, $requireActiveTargets);
        $stored = $this->storage->storeUploadedFile($file);

        $stmt = $this->pdo->prepare("
            INSERT INTO photos (
                album_id,
                category_id,
                subject,
                description,
                original_filename,
                original_path,
                optimized_path,
                thumbnail_path,
                file_size,
                optimized_width,
                optimized_height,
                thumbnail_width,
                thumbnail_height,
                is_active,
                created_by,
                updated_by
            ) VALUES (
                :album_id,
                :category_id,
                :subject,
                :description,
                :original_filename,
                :original_path,
                :optimized_path,
                :thumbnail_path,
                :file_size,
                :optimized_width,
                :optimized_height,
                :thumbnail_width,
                :thumbnail_height,
                :is_active,
                :user_id,
                :user_id
            )
        ");

        $stmt->execute([
            'album_id' => $data['album_id'],
            'category_id' => $data['category_id'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'original_filename' => $stored['original_filename'],
            'original_path' => $stored['original_path'],
            'optimized_path' => $stored['optimized_path'],
            'thumbnail_path' => $stored['thumbnail_path'],
            'file_size' => $stored['file_size'],
            'optimized_width' => $stored['optimized_width'],
            'optimized_height' => $stored['optimized_height'],
            'thumbnail_width' => $stored['thumbnail_width'],
            'thumbnail_height' => $stored['thumbnail_height'],
            'is_active' => $data['is_active'],
            'user_id' => $userId ?: null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $payload, ?array $file, int $userId, bool $requireActiveTargets = true): void
    {
        $photo = $this->find($id);
        if (!$photo) {
            throw new \RuntimeException('Photo not found.');
        }

        $data = $this->validatePayload($payload, $requireActiveTargets);
        $stored = null;

        if ($file && ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $stored = $this->storage->storeUploadedFile($file);
        }

        $fields = [
            'album_id = :album_id',
            'category_id = :category_id',
            'subject = :subject',
            'description = :description',
            'is_active = :is_active',
            'updated_by = :user_id',
        ];
        $params = [
            'album_id' => $data['album_id'],
            'category_id' => $data['category_id'],
            'subject' => $data['subject'],
            'description' => $data['description'],
            'is_active' => $data['is_active'],
            'user_id' => $userId ?: null,
            'id' => $id,
        ];

        if ($stored) {
            $fields[] = 'original_filename = :original_filename';
            $fields[] = 'original_path = :original_path';
            $fields[] = 'optimized_path = :optimized_path';
            $fields[] = 'thumbnail_path = :thumbnail_path';
            $fields[] = 'file_size = :file_size';
            $fields[] = 'optimized_width = :optimized_width';
            $fields[] = 'optimized_height = :optimized_height';
            $fields[] = 'thumbnail_width = :thumbnail_width';
            $fields[] = 'thumbnail_height = :thumbnail_height';

            $params['original_filename'] = $stored['original_filename'];
            $params['original_path'] = $stored['original_path'];
            $params['optimized_path'] = $stored['optimized_path'];
            $params['thumbnail_path'] = $stored['thumbnail_path'];
            $params['file_size'] = $stored['file_size'];
            $params['optimized_width'] = $stored['optimized_width'];
            $params['optimized_height'] = $stored['optimized_height'];
            $params['thumbnail_width'] = $stored['thumbnail_width'];
            $params['thumbnail_height'] = $stored['thumbnail_height'];
        }

        $sql = "UPDATE photos SET " . implode(', ', $fields) . " WHERE id = :id AND deleted_at IS NULL";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        if ($stored) {
            $this->storage->deleteAssets($photo);
        }
    }

    public function delete(int $id, int $userId): void
    {
        $photo = $this->find($id);
        if (!$photo) {
            throw new \RuntimeException('Photo not found.');
        }

        $stmt = $this->pdo->prepare("
            UPDATE photos
            SET deleted_at = NOW(),
                is_active = 0,
                updated_by = :user_id
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId ?: null,
        ]);

        $this->storage->deleteAssets($photo);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT *
            FROM photos
            WHERE id = :id AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findMany(array $ids, bool $onlyActive = true): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "
            SELECT *
            FROM photos
            WHERE deleted_at IS NULL
              AND id IN ($placeholders)
        ";
        if ($onlyActive) {
            $sql .= " AND is_active = 1";
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($ids);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $map = [];
        foreach ($rows as $row) {
            $map[(int)$row['id']] = $row;
        }
        $ordered = [];
        foreach ($ids as $id) {
            if (isset($map[$id])) {
                $ordered[] = $map[$id];
            }
        }
        return $ordered;
    }

    private function validatePayload(array $payload, bool $requireActiveTargets): array
    {
        $albumId = (int)($payload['album_id'] ?? 0);
        $categoryId = (int)($payload['category_id'] ?? 0);
        $subject = trim((string)($payload['subject'] ?? ''));
        $description = trim((string)($payload['description'] ?? ''));
        $isActive = !empty($payload['is_active']) ? 1 : 0;

        if ($albumId <= 0) {
            throw new \InvalidArgumentException('Please choose an album.');
        }
        if (!$this->albumIsUsable($albumId, $requireActiveTargets)) {
            throw new \InvalidArgumentException('The selected album is not available.');
        }
        $categoryValue = null;
        if ($categoryId > 0) {
            if (!$this->categoryIsUsable($categoryId, $requireActiveTargets)) {
                throw new \InvalidArgumentException('The selected category is not available.');
            }
            $categoryValue = $categoryId;
        }

        if ($subject === '') {
            throw new \InvalidArgumentException('Describe who or what is in the photo.');
        }

        return [
            'album_id' => $albumId,
            'category_id' => $categoryValue,
            'subject' => $subject,
            'description' => $description !== '' ? $description : null,
            'is_active' => $isActive,
        ];
    }

    private function albumIsUsable(int $albumId, bool $requireActive): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id FROM photo_albums
            WHERE id = :id AND deleted_at IS NULL" . ($requireActive ? " AND is_active = 1" : "") . "
            LIMIT 1
        ");
        $stmt->execute(['id' => $albumId]);
        return (bool)$stmt->fetchColumn();
    }

    private function categoryIsUsable(int $categoryId, bool $requireActive): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT id FROM photo_categories
            WHERE id = :id AND deleted_at IS NULL" . ($requireActive ? " AND is_active = 1" : "") . "
            LIMIT 1
        ");
        $stmt->execute(['id' => $categoryId]);
        return (bool)$stmt->fetchColumn();
    }
}
