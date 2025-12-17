<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for BibleAnalyticsService.
 */
namespace App\Services;

use App\Core\Auth;
use DateTimeInterface;
use PDO;

class BibleAnalyticsService
{
    private PDO $pdo;
    private Auth $auth;

    public function __construct(PDO $pdo, Auth $auth)
    {
        $this->pdo = $pdo;
        $this->auth = $auth;
    }

    public function recordChapterView(int $book, int $chapter): void
    {
        $this->track('view_chapter', [
            'book' => $book,
            'chapter' => $chapter,
        ]);
    }

    public function recordSearch(string $term): void
    {
        $this->track('search', [
            'search_term' => $term,
        ]);
    }

    public function recordNoteAdded(int $book, int $chapter, int $verse): void
    {
        $this->track('add_note', [
            'book' => $book,
            'chapter' => $chapter,
            'verse' => $verse,
        ]);
    }

    public function recordBookmarkAdded(int $book, int $chapter, ?int $verse = null): void
    {
        $this->track('add_bookmark', [
            'book' => $book,
            'chapter' => $chapter,
            'verse' => $verse,
        ]);
    }

    public function recordProgressUpdate(int $book, int $chapter, ?int $verse = null): void
    {
        $this->track('mark_progress', [
            'book' => $book,
            'chapter' => $chapter,
            'verse' => $verse,
        ]);
    }

    public function recordAiSearch(string $query, array $keywords = []): void
    {
        $metadata = [];
        if (!empty($keywords)) {
            $metadata['keywords'] = array_values(array_unique($keywords));
        }
        $this->track('ai_search', [
            'search_term' => $query,
            'metadata' => $metadata ?: null,
        ]);
    }

    public function actionCounts(DateTimeInterface $start, DateTimeInterface $end): array
    {
        $stmt = $this->pdo->prepare("
            SELECT action, COUNT(*) AS total
            FROM bible_usage_events
            WHERE occurred_at BETWEEN :start AND :end
            GROUP BY action
        ");
        $stmt->execute([
            'start' => $start->format('Y-m-d H:i:s'),
            'end' => $end->format('Y-m-d H:i:s'),
        ]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $totals = [
            'view_chapter' => 0,
            'search' => 0,
            'add_note' => 0,
            'add_bookmark' => 0,
            'mark_progress' => 0,
            'ai_search' => 0,
        ];

        foreach ($rows as $row) {
            $action = $row['action'] ?? '';
            if (array_key_exists($action, $totals)) {
                $totals[$action] = (int)$row['total'];
            }
        }

        return $totals;
    }

    public function topBooks(DateTimeInterface $start, DateTimeInterface $end, int $limit = 5, ?string $action = null): array
    {
        $sql = "
            SELECT b.book AS book_name, e.book AS book_id, COUNT(*) AS total
            FROM bible_usage_events e
            JOIN books_of_the_bible b ON b.id = e.book
            WHERE e.book IS NOT NULL
              AND e.occurred_at BETWEEN :start AND :end
        ";
        if ($action) {
            $sql .= " AND e.action = :action";
        } else {
            $sql .= " AND e.action IN ('view_chapter','mark_progress','add_bookmark','add_note')";
        }
        $sql .= "
            GROUP BY e.book, b.book
            ORDER BY total DESC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':start', $start->format('Y-m-d H:i:s'));
        $stmt->bindValue(':end', $end->format('Y-m-d H:i:s'));
        if ($action) {
            $stmt->bindValue(':action', $action);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function topChapters(DateTimeInterface $start, DateTimeInterface $end, int $limit = 5, ?string $action = null): array
    {
        $sql = "
            SELECT b.book AS book_name, e.book AS book_id, e.chapter, COUNT(*) AS total
            FROM bible_usage_events e
            JOIN books_of_the_bible b ON b.id = e.book
            WHERE e.book IS NOT NULL AND e.chapter IS NOT NULL
              AND e.occurred_at BETWEEN :start AND :end
        ";
        if ($action) {
            $sql .= " AND e.action = :action";
        } else {
            $sql .= " AND e.action IN ('view_chapter','mark_progress','add_bookmark','add_note')";
        }
        $sql .= "
            GROUP BY e.book, e.chapter, b.book
            ORDER BY total DESC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':start', $start->format('Y-m-d H:i:s'));
        $stmt->bindValue(':end', $end->format('Y-m-d H:i:s'));
        if ($action) {
            $stmt->bindValue(':action', $action);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function popularSearches(DateTimeInterface $start, DateTimeInterface $end, int $limit = 5): array
    {
        $stmt = $this->pdo->prepare("
            SELECT search_term, COUNT(*) AS total
            FROM bible_usage_events
            WHERE action = 'search'
              AND search_term IS NOT NULL
              AND occurred_at BETWEEN :start AND :end
            GROUP BY search_term
            ORDER BY total DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':start', $start->format('Y-m-d H:i:s'));
        $stmt->bindValue(':end', $end->format('Y-m-d H:i:s'));
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function recentAiSearches(DateTimeInterface $start, DateTimeInterface $end, int $limit = 8): array
    {
        $stmt = $this->pdo->prepare("
            SELECT search_term, metadata, occurred_at
            FROM bible_usage_events
            WHERE action = 'ai_search'
              AND occurred_at BETWEEN :start AND :end
            ORDER BY occurred_at DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':start', $start->format('Y-m-d H:i:s'));
        $stmt->bindValue(':end', $end->format('Y-m-d H:i:s'));
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(function (array $row): array {
            $meta = [];
            if (!empty($row['metadata'])) {
                $decoded = json_decode($row['metadata'], true);
                if (is_array($decoded)) {
                    $meta = $decoded;
                }
            }
            return [
                'search_term' => $row['search_term'],
                'keywords' => array_values(array_filter($meta['keywords'] ?? [])),
                'occurred_at' => $row['occurred_at'],
            ];
        }, $rows);
    }

    public function timeline(DateTimeInterface $start, DateTimeInterface $end, ?string $action = null): array
    {
        $sql = "
            SELECT DATE(occurred_at) AS day, COUNT(*) AS total
            FROM bible_usage_events
            WHERE occurred_at BETWEEN :start AND :end
        ";
        if ($action) {
            $sql .= " AND action = :action";
        }
        $sql .= "
            GROUP BY DATE(occurred_at)
            ORDER BY day ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':start', $start->format('Y-m-d H:i:s'));
        $stmt->bindValue(':end', $end->format('Y-m-d H:i:s'));
        if ($action) {
            $stmt->bindValue(':action', $action);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function track(string $action, array $payload = []): void
    {
        try {
            $user = $this->auth->currentUser();
            $userId = isset($payload['user_id']) ? (int)$payload['user_id'] : ($user['id'] ?? null);
            $metadata = $payload['metadata'] ?? null;
            if (is_array($metadata)) {
                $metadata = json_encode($metadata, JSON_UNESCAPED_UNICODE);
            } elseif ($metadata !== null && !is_string($metadata)) {
                $metadata = json_encode($metadata);
            }

            $stmt = $this->pdo->prepare("
                INSERT INTO bible_usage_events
                    (user_id, action, book, chapter, verse, search_term, metadata, ip_address, user_agent, occurred_at)
                VALUES
                    (:user_id, :action, :book, :chapter, :verse, :search_term, :metadata, :ip_address, :user_agent, NOW())
            ");
            $stmt->execute([
                'user_id' => $userId,
                'action' => $action,
                'book' => $payload['book'] ?? null,
                'chapter' => $payload['chapter'] ?? null,
                'verse' => $payload['verse'] ?? null,
                'search_term' => isset($payload['search_term']) ? mb_substr((string)$payload['search_term'], 0, 255) : null,
                'metadata' => $metadata,
                'ip_address' => $payload['ip'] ?? $this->clientIp(),
                'user_agent' => mb_substr($payload['user_agent'] ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (\Throwable $e) {
            // Do not interrupt the main request flow if analytics logging fails.
        }
    }

    private function clientIp(): ?string
    {
        $keys = [
            'HTTP_X_FORWARDED_FOR',
            'HTTP_CLIENT_IP',
            'REMOTE_ADDR',
        ];
        foreach ($keys as $key) {
            if (!empty($_SERVER[$key])) {
                $value = explode(',', (string)$_SERVER[$key])[0];
                $value = trim($value);
                if ($value !== '') {
                    return mb_substr($value, 0, 45);
                }
            }
        }
        return null;
    }
}
