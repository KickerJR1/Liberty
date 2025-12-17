<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for NewsService.
 */
namespace App\Services;

use PDO;

class NewsService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function list(int $limit = 20, bool $onlyPublished = true, string $sort = 'date', string $direction = 'desc'): array
    {
        $where = $onlyPublished ? 'WHERE n.is_published = 1' : '';
        $sortMap = [
            'date' => 'n.created_at',
            'title' => 'n.title',
            'author' => 'u.username',
        ];
        $orderBy = $sortMap[$sort] ?? $sortMap['date'];
        $dir = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';
        $stmt = $this->pdo->prepare("
            SELECT n.*, u.username AS author_name
            FROM news_articles n
            LEFT JOIN users u ON u.id = n.author_id
            {$where}
            ORDER BY {$orderBy} {$dir}
            LIMIT :lim
        ");
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT n.*, u.username AS author_name
            FROM news_articles n
            LEFT JOIN users u ON u.id = n.author_id
            WHERE n.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT n.*, u.username AS author_name
            FROM news_articles n
            LEFT JOIN users u ON u.id = n.author_id
            WHERE n.slug = :slug
            LIMIT 1
        ");
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function store(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO news_articles (title, slug, body, excerpt, image_path, is_published, published_at, author_id, created_by, updated_by)
            VALUES (:title, :slug, :body, :excerpt, :image, :published, :published_at, :author_id, :created_by, :updated_by)
        ");
        $stmt->execute([
            'title' => $data['title'],
            'slug' => $data['slug'],
            'body' => $data['body'],
            'excerpt' => $data['excerpt'] ?? null,
            'image' => $data['image_path'] ?? null,
            'published' => (int)($data['is_published'] ?? 0),
            'published_at' => $data['published_at'] ?? null,
            'author_id' => $data['author_id'],
            'created_by' => $data['created_by'],
            'updated_by' => $data['updated_by'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE news_articles
            SET title = :title,
                slug = :slug,
                body = :body,
                excerpt = :excerpt,
                image_path = :image,
                is_published = :published,
                published_at = :published_at,
                author_id = :author_id,
                updated_by = :updated_by
            WHERE id = :id
        ");
        $stmt->execute([
            'title' => $data['title'],
            'slug' => $data['slug'],
            'body' => $data['body'],
            'excerpt' => $data['excerpt'] ?? null,
            'image' => $data['image_path'] ?? null,
            'published' => (int)($data['is_published'] ?? 0),
            'published_at' => $data['published_at'] ?? null,
            'author_id' => $data['author_id'],
            'updated_by' => $data['updated_by'],
            'id' => $id,
        ]);
    }

    public function setPublished(int $id, bool $published, int $userId): void
    {
        $stmt = $this->pdo->prepare("
            UPDATE news_articles
            SET is_published = :published,
                published_at = CASE WHEN :published = 1 THEN COALESCE(published_at, NOW()) ELSE NULL END,
                updated_by = :updated_by
            WHERE id = :id
        ");
        $stmt->execute([
            'published' => $published ? 1 : 0,
            'updated_by' => $userId,
            'id' => $id,
        ]);
    }
}
