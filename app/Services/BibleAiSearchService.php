<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for BibleAiSearchService.
 */
namespace App\Services;

use PDO;

class BibleAiSearchService
{
    private PDO $pdo;

    private array $themes = [
        'hope' => [
            'title' => 'Hope & Encouragement',
            'keywords' => ['hope', 'future', 'encourage', 'encouragement', 'strength', 'courage', 'fear', 'afraid', 'comfort'],
            'insight' => 'These verses highlight God’s promises of strength and comfort when life feels uncertain.',
        ],
        'faith' => [
            'title' => 'Faith & Trust',
            'keywords' => ['faith', 'believe', 'belief', 'trust', 'obedience', 'faithful', 'steadfast'],
            'insight' => 'Faith passages remind us to trust the Lord even when the path forward is not visible.',
        ],
        'love' => [
            'title' => 'Love & Compassion',
            'keywords' => ['love', 'compassion', 'kindness', 'mercy', 'grace', 'neighbor'],
            'insight' => 'Scriptures about love emphasize God’s heart for compassion, forgiveness, and unity.',
        ],
        'prayer' => [
            'title' => 'Prayer & Worship',
            'keywords' => ['pray', 'prayer', 'worship', 'praise', 'supplication', 'petition', 'thanksgiving'],
            'insight' => 'Prayer verses encourage honest conversation with God and confident praise.',
        ],
        'wisdom' => [
            'title' => 'Wisdom & Guidance',
            'keywords' => ['wisdom', 'knowledge', 'understanding', 'discern', 'guide', 'instruction', 'teach'],
            'insight' => 'Wisdom passages urge us to seek God’s instruction and walk in understanding.',
        ],
        'forgiveness' => [
            'title' => 'Repentance & Forgiveness',
            'keywords' => ['forgive', 'forgiveness', 'repent', 'mercy', 'grace', 'confess', 'sin'],
            'insight' => 'These verses speak to repentance, grace, and the freedom that comes with forgiveness.',
        ],
        'healing' => [
            'title' => 'Healing & Restoration',
            'keywords' => ['heal', 'healing', 'restore', 'restoration', 'peace', 'broken', 'sick'],
            'insight' => 'Healing passages point to God’s restorative power for the heart, body, and soul.',
        ],
    ];

    private array $stopWords = [
        'the', 'and', 'a', 'to', 'of', 'in', 'for', 'with', 'on', 'at', 'is', 'are', 'was', 'were', 'be',
        'about', 'that', 'this', 'my', 'our', 'your', 'how', 'what', 'where', 'when', 'why', 'who', 'whom',
        'me', 'you', 'it', 'we', 'they', 'them', 'their',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function analyze(string $query): array
    {
        $query = trim($query);
        if ($query === '') {
            throw new \InvalidArgumentException('Please enter a question or topic.');
        }

        $normalized = mb_strtolower($query, 'UTF-8');
        $tokens = array_values(array_filter(preg_split('/[^a-z0-9]+/i', $normalized)));
        $tokens = array_values(array_filter($tokens, fn($token) => $token !== '' && !in_array($token, $this->stopWords, true)));

        $scoredThemes = $this->scoreThemes($normalized, $tokens);

        if (empty($scoredThemes)) {
            $verses = $this->fetchVerses(array_slice($tokens, 0, 3), 5);
            return [
                'query' => $query,
                'themes' => [],
                'verses' => $verses,
                'message' => 'Showing general results for your question.',
            ];
        }

        usort($scoredThemes, fn($a, $b) => $b['score'] <=> $a['score']);
        $topThemes = array_slice($scoredThemes, 0, 3);

        $responseThemes = [];
        foreach ($topThemes as $themeScore) {
            $theme = $this->themes[$themeScore['key']];
            $searchKeywords = $themeScore['matches'] ?: array_slice($theme['keywords'], 0, 2);
            $verses = $this->fetchVerses($searchKeywords, 4);
            $responseThemes[] = [
                'key' => $themeScore['key'],
                'title' => $theme['title'],
                'insight' => $theme['insight'],
                'matches' => $searchKeywords,
                'verses' => $verses,
            ];
        }

        return [
            'query' => $query,
            'themes' => $responseThemes,
        ];
    }

    private function scoreThemes(string $normalizedQuery, array $tokens): array
    {
        $results = [];
        foreach ($this->themes as $key => $theme) {
            $matches = [];
            foreach ($theme['keywords'] as $keyword) {
                if (in_array($keyword, $tokens, true) || str_contains($normalizedQuery, $keyword)) {
                    $matches[] = $keyword;
                }
            }
            $matches = array_values(array_unique($matches));
            if (!empty($matches)) {
                $results[] = [
                    'key' => $key,
                    'score' => count($matches),
                    'matches' => $matches,
                ];
            }
        }
        return $results;
    }

    private function fetchVerses(array $keywords, int $limit = 4): array
    {
        $keywords = array_values(array_filter(array_unique(array_map('trim', $keywords))));
        if (empty($keywords)) {
            return [];
        }

        $clauses = [];
        $params = [];
        foreach ($keywords as $index => $keyword) {
            $param = ':kw' . $index;
            $clauses[] = "v.text LIKE {$param}";
            $params[$param] = '%' . $keyword . '%';
        }

        $sql = "
            SELECT v.book, v.chapter, v.verse, v.text, b.book AS book_name
            FROM bible_verses_kjv v
            JOIN books_of_the_bible b ON b.id = v.book
            WHERE " . implode(' OR ', $clauses) . "
            ORDER BY v.book, v.chapter, v.verse
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $param => $value) {
            $stmt->bindValue($param, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map(fn(array $row) => [
            'book' => (int)$row['book'],
            'book_name' => $row['book_name'],
            'chapter' => (int)$row['chapter'],
            'verse' => (int)$row['verse'],
            'text' => $row['text'],
        ], $rows);
    }
}
