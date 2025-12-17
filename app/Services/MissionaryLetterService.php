<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for MissionaryLetterService.
 */
namespace App\Services;

use PDO;

class MissionaryLetterService
{
    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const MAX_FILE_SIZE = 15_000_000; // 15 MB
    private const STORAGE_DIR = 'public/assets/missionary_letters';

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public function listForMissionary(int $missionaryId): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT id, missionary_id, title, stored_filename, original_filename, mime_type, file_size, uploaded_at, sort_order
                FROM missionary_letters
                WHERE missionary_id = :mid
                ORDER BY sort_order ASC, uploaded_at DESC, id DESC
            ");
            $stmt->execute(['mid' => $missionaryId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            // If the table is missing (migration not run yet), fail gracefully.
            return [];
        }
    }

    public function store(int $missionaryId, array $file, ?string $title, ?int $userId = null): int
    {
        $this->validateUpload($file);

        $originalName = $file['name'] ?? 'letter';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $extension = preg_replace('/[^a-z0-9]/', '', $extension);
        $storedName = uniqid('missionary_letter_', true) . ($extension ? '.' . $extension : '');

        $this->ensureDirectory();
        $absolutePath = base_path(self::STORAGE_DIR . DIRECTORY_SEPARATOR . $storedName);
        if (!move_uploaded_file((string)$file['tmp_name'], $absolutePath)) {
            throw new \RuntimeException('Unable to save the uploaded letter.');
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO missionary_letters (missionary_id, title, stored_filename, original_filename, mime_type, file_size, uploaded_at, created_by, sort_order)
            VALUES (:mid, :title, :stored, :original, :mime, :size, NOW(), :uid, :sort)
        ");
        $stmt->execute([
            'mid' => $missionaryId,
            'title' => $this->cleanTitle($title, $originalName),
            'stored' => $storedName,
            'original' => $originalName,
            'mime' => $file['type'] ?? null,
            'size' => $file['size'] ?? null,
            'uid' => $userId,
            'sort' => $this->nextSortOrder($missionaryId),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function rename(int $missionaryId, int $letterId, string $title): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE missionary_letters
            SET title = :title, updated_at = NOW()
            WHERE id = :id AND missionary_id = :mid
        ");
        $stmt->execute([
            'title' => $this->cleanTitle($title),
            'id' => $letterId,
            'mid' => $missionaryId,
        ]);
        if ($stmt->rowCount() === 0) {
            throw new \RuntimeException('Letter not found.');
        }
    }

    public function delete(int $missionaryId, int $letterId): void
    {
        $stmt = $this->pdo->prepare("
            SELECT stored_filename
            FROM missionary_letters
            WHERE id = :id AND missionary_id = :mid
            LIMIT 1
        ");
        $stmt->execute(['id' => $letterId, 'mid' => $missionaryId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            throw new \RuntimeException('Letter not found.');
        }

        $this->deleteFile($row['stored_filename'] ?? null);

        $delete = $this->pdo->prepare("DELETE FROM missionary_letters WHERE id = :id AND missionary_id = :mid");
        $delete->execute(['id' => $letterId, 'mid' => $missionaryId]);
    }

    public function publicPath(?string $storedFilename): ?string
    {
        if (!$storedFilename) {
            return null;
        }
        return '/assets/missionary_letters/' . ltrim($storedFilename, '/');
    }

    /**
     * Reorder letters for a missionary based on the provided array of letter IDs.
     *
     * @param int[] $orderedIds
     */
    public function reorder(int $missionaryId, array $orderedIds): void
    {
        if (empty($orderedIds)) {
            return;
        }

        $filtered = array_values(array_unique(array_map('intval', $orderedIds)));
        if (empty($filtered)) {
            return;
        }

        $placeholders = implode(',', array_fill(0, count($filtered), '?'));
        $stmt = $this->pdo->prepare("
            SELECT id FROM missionary_letters
            WHERE missionary_id = ? AND id IN ($placeholders)
        ");
        $stmt->execute(array_merge([$missionaryId], $filtered));
        $validIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $orderMap = [];
        $position = 1;
        foreach ($filtered as $id) {
            if (in_array($id, $validIds)) {
                $orderMap[$id] = $position++;
            }
        }

        if (empty($orderMap)) {
            return;
        }

        $update = $this->pdo->prepare("
            UPDATE missionary_letters
            SET sort_order = :sort
            WHERE id = :id AND missionary_id = :mid
        ");
        foreach ($orderMap as $id => $sort) {
            $update->execute([
                'sort' => $sort,
                'id' => $id,
                'mid' => $missionaryId,
            ]);
        }
    }

    private function validateUpload(array $file): void
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Please choose a file to upload.');
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0) {
            throw new \RuntimeException('Uploaded file is empty.');
        }
        if ($size > self::MAX_FILE_SIZE) {
            throw new \RuntimeException('Letters must be smaller than 15MB.');
        }

        $extension = strtolower((string)pathinfo($file['name'] ?? '', PATHINFO_EXTENSION));
        $extension = preg_replace('/[^a-z0-9]/', '', $extension);
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new \RuntimeException('Only PDF or image files are allowed.');
        }
    }

    private function ensureDirectory(): void
    {
        $dir = base_path(self::STORAGE_DIR);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
    }

    private function deleteFile(?string $storedFilename): void
    {
        if (!$storedFilename) {
            return;
        }
        $path = base_path(self::STORAGE_DIR . DIRECTORY_SEPARATOR . $storedFilename);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    private function cleanTitle(?string $title, ?string $fallback = null): ?string
    {
        $title = trim((string)$title);
        if ($title === '' && $fallback !== null) {
            $title = trim((string)$fallback);
        }
        return $title !== '' ? $title : null;
    }

    private function nextSortOrder(int $missionaryId): int
    {
        $stmt = $this->pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM missionary_letters WHERE missionary_id = :mid");
        $stmt->execute(['mid' => $missionaryId]);
        return ((int)$stmt->fetchColumn()) + 1;
    }
}
