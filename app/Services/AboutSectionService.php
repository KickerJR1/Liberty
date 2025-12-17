<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for AboutSectionService.
 */
namespace App\Services;

use App\Core\Auth;
use PDO;

class AboutSectionService
{
    private PDO $pdo;
    private Auth $auth;

    public function __construct(PDO $pdo, Auth $auth)
    {
        $this->pdo = $pdo;
        $this->auth = $auth;
    }

    public function all(bool $onlyActive = true): array
    {
        $sql = "SELECT * FROM about_sections WHERE deleted_at IS NULL";
        if ($onlyActive) {
            $sql .= " AND is_active = 1";
        }
        $sql .= " ORDER BY sort_order ASC, id ASC";
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM about_sections WHERE id = :id AND deleted_at IS NULL LIMIT 1");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $payload): int
    {
        $data = $this->validate($payload);
        $stmt = $this->pdo->prepare("
            INSERT INTO about_sections (title, section_type, content, sort_order, is_active, created_by, updated_by)
            VALUES (:title, :section_type, :content, :sort_order, :is_active, :user, :user)
        ");
        $stmt->execute([
            'title' => $data['title'],
            'section_type' => $data['section_type'],
            'content' => $data['content'],
            'sort_order' => $data['sort_order'],
            'is_active' => $data['is_active'],
            'user' => $this->userId(),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $payload): void
    {
        $existing = $this->find($id);
        if (!$existing) {
            throw new \RuntimeException('Section not found.');
        }

        $data = $this->validate($payload);
        $stmt = $this->pdo->prepare("
            UPDATE about_sections
            SET title = :title,
                section_type = :section_type,
                content = :content,
                sort_order = :sort_order,
                is_active = :is_active,
                updated_by = :user
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([
            'title' => $data['title'],
            'section_type' => $data['section_type'],
            'content' => $data['content'],
            'sort_order' => $data['sort_order'],
            'is_active' => $data['is_active'],
            'user' => $this->userId(),
            'id' => $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare("UPDATE about_sections SET deleted_at = NOW(), is_active = 0 WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    private function validate(array $payload): array
    {
        $title = trim((string)($payload['title'] ?? ''));
        $type = strtolower(trim((string)($payload['section_type'] ?? 'general')));
        $content = trim((string)($payload['content'] ?? ''));
        $sortOrder = (int)($payload['sort_order'] ?? 0);
        $isActive = !empty($payload['is_active']) ? 1 : 0;

        if ($title === '') {
            throw new \InvalidArgumentException('Title is required.');
        }
        if ($content === '') {
            throw new \InvalidArgumentException('Content is required.');
        }
        if ($sortOrder < 0) {
            $sortOrder = 0;
        }
        $allowedTypes = ['history', 'address', 'contact', 'additional', 'general'];
        if (!in_array($type, $allowedTypes, true)) {
            $type = 'general';
        }

        return [
            'title' => $title,
            'section_type' => $type,
            'content' => $content,
            'sort_order' => $sortOrder,
            'is_active' => $isActive,
        ];
    }

    private function userId(): ?int
    {
        return $this->auth->currentUser()['id'] ?? null;
    }
}
