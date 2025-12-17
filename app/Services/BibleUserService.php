<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for BibleUserService.
 */
namespace App\Services;

use PDO;

class BibleUserService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function notes(int $userId, int $book, int $chapter): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM bible_notes
            WHERE user_id = :uid AND book = :book AND chapter = :chapter
            ORDER BY verse ASC, updated_at DESC
        ");
        $stmt->execute([
            'uid' => $userId,
            'book' => $book,
            'chapter' => $chapter,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function addNote(int $userId, array $payload): void
    {
        $book = (int)($payload['book'] ?? 0);
        $chapter = (int)($payload['chapter'] ?? 0);
        $verse = (int)($payload['verse'] ?? 0);
        $text = trim((string)($payload['note_text'] ?? ''));
        if ($book <= 0 || $chapter <= 0 || $verse <= 0 || $text === '') {
            throw new \InvalidArgumentException('All fields are required for notes.');
        }
        $stmt = $this->pdo->prepare("
            INSERT INTO bible_notes (user_id, book, chapter, verse, note_text)
            VALUES (:uid, :book, :chapter, :verse, :text)
        ");
        $stmt->execute([
            'uid' => $userId,
            'book' => $book,
            'chapter' => $chapter,
            'verse' => $verse,
            'text' => $text,
        ]);
    }

    public function deleteNote(int $userId, int $noteId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM bible_notes WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $noteId, 'uid' => $userId]);
    }

    public function bookmarks(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM bible_bookmarks
            WHERE user_id = :uid
            ORDER BY created_at DESC
        ");
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function addBookmark(int $userId, array $payload): void
    {
        $book = (int)($payload['book'] ?? 0);
        $chapter = (int)($payload['chapter'] ?? 0);
        $verse = isset($payload['verse']) ? (int)$payload['verse'] : null;
        $label = trim((string)($payload['label'] ?? ''));
        if ($book <= 0 || $chapter <= 0) {
            throw new \InvalidArgumentException('Book and chapter are required.');
        }
        $stmt = $this->pdo->prepare("
            INSERT INTO bible_bookmarks (user_id, book, chapter, verse, label)
            VALUES (:uid, :book, :chapter, :verse, :label)
        ");
        $stmt->execute([
            'uid' => $userId,
            'book' => $book,
            'chapter' => $chapter,
            'verse' => $verse ?: null,
            'label' => $label ?: null,
        ]);
    }

    public function updateBookmark(int $userId, int $bookmarkId, array $payload): void
    {
        $book = (int)($payload['book'] ?? 0);
        $chapter = (int)($payload['chapter'] ?? 0);
        $verse = isset($payload['verse']) ? (int)$payload['verse'] : null;
        $label = trim((string)($payload['label'] ?? ''));
        if ($book <= 0 || $chapter <= 0) {
            throw new \InvalidArgumentException('Book and chapter are required.');
        }
        $stmt = $this->pdo->prepare("
            UPDATE bible_bookmarks
               SET book = :book,
                   chapter = :chapter,
                   verse = :verse,
                   label = :label
             WHERE id = :id AND user_id = :uid
        ");
        $stmt->execute([
            'book' => $book,
            'chapter' => $chapter,
            'verse' => $verse ?: null,
            'label' => $label ?: null,
            'id' => $bookmarkId,
            'uid' => $userId,
        ]);
    }

    public function deleteBookmark(int $userId, int $bookmarkId): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM bible_bookmarks WHERE id = :id AND user_id = :uid");
        $stmt->execute(['id' => $bookmarkId, 'uid' => $userId]);
    }

    public function progress(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM bible_read_progress WHERE user_id = :uid LIMIT 1");
        $stmt->execute(['uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function updateProgress(int $userId, int $book, int $chapter, int $verse = 1): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO bible_read_progress (user_id, last_book, last_chapter, last_verse)
            VALUES (:uid, :book, :chapter, :verse)
            ON DUPLICATE KEY UPDATE
                last_book = VALUES(last_book),
                last_chapter = VALUES(last_chapter),
                last_verse = VALUES(last_verse),
                updated_at = CURRENT_TIMESTAMP
        ");
        $stmt->execute([
            'uid' => $userId,
            'book' => $book,
            'chapter' => $chapter,
            'verse' => $verse,
        ]);
    }
}
