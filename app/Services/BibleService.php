<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for BibleService.
 */
namespace App\Services;

use PDO;

class BibleService
{
    private PDO $pdo;
    private string $booksTable;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        $this->booksTable = 'books_of_the_bible';
    }

    public function books(): array
    {
        $stmt = $this->pdo->query("SELECT id, book, Testament FROM {$this->booksTable} ORDER BY id ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function chaptersForBook(int $bookId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT DISTINCT chapter
            FROM bible_verses_kjv
            WHERE book = :book
            ORDER BY chapter ASC
        ");
        $stmt->execute(['book' => $bookId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function verses(int $bookId, int $chapter): array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, verse, text
            FROM bible_verses_kjv
            WHERE book = :book AND chapter = :chapter
            ORDER BY verse ASC
        ");
        $stmt->execute([
            'book' => $bookId,
            'chapter' => $chapter,
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function search(string $term, int $limit = 25): array
    {
        $stmt = $this->pdo->prepare("
            SELECT v.book, v.chapter, v.verse, v.text, b.book AS book_name
            FROM bible_verses_kjv v
            JOIN {$this->booksTable} b ON b.id = v.book
            WHERE v.text LIKE :term
            ORDER BY v.book, v.chapter, v.verse
            LIMIT :limit
        ");
        $stmt->bindValue(':term', '%' . $term . '%', PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

}
