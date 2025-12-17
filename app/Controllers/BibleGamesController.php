<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Support\AccessLevel;
use DateTimeImmutable;
use PDO;

/**
 * Controller for BibleGamesController.
 */
class BibleGamesController extends Controller
{
    private PDO $pdo;
    private array $books = [];

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->books = $this->loadBooks();
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->ensureAuth();
        $user = $this->app->auth()->currentUser();
        $userId = (int)($user['id'] ?? 0);
        $groupId = $this->userGroupId($userId);
        $assignment = $groupId ? $this->currentAssignment($groupId) : null;
        $roleSlugs = array_column($this->app->auth()->getUserRoleRecords($userId), 'slug');
        $manageRoles = ['teacher', 'administrator', 'super-admin', 'pastor'];
        $canManageExtras = (bool)array_intersect($manageRoles, $roleSlugs);
        $this->view('bible/games/index', [
            'assignment' => $assignment,
            'books' => $this->books,
            'groupId' => $groupId,
            'groupName' => $assignment['group_name'] ?? null,
            'canManageExtras' => $canManageExtras,
        ], ['title' => 'Bible Adventures']);
    }

    /**
     * Handle assignments.
     * @return void
     */
    public function assignments(): void
    {
        $this->ensureManager();
        $groups = $this->memoryGroups();
        $list = $this->listAssignments();
        $this->view('bible/games/assignments', [
            'groups' => $groups,
            'books' => $this->books,
            'assignments' => $list,
            'error' => null,
            'success' => $this->request->query('success'),
            'csrfToken' => $this->csrfToken(),
            'chaptersByBook' => $this->chaptersByBook(),
            'versesByBook' => $this->versesByBookChapter(),
        ], ['title' => 'Bible Adventures - Assignments']);
    }

    /**
     * Handle storeAssignment.
     * @return void
     */
    public function storeAssignment(): void
    {
        $this->ensureManager();
        $this->validateCsrfToken();
        $input = $this->request->input();
        try {
            $groupId = (int)$input['group_id'];
            $bookId = (int)$input['book'];
            $chapter = (int)$input['chapter'];
            $verseStart = (int)$input['verse_start'];
            $verseEnd = (int)($input['verse_end'] ?? $verseStart);
            $weekStart = new DateTimeImmutable($input['week_start']);
            $weekEnd = new DateTimeImmutable($input['week_end']);
            $stmt = $this->pdo->prepare("
                INSERT INTO bible_memory_assignments (group_id, verse_book_id, verse_chapter, verse_start_verse, verse_end_verse, week_start, week_end, created_by)
                VALUES (:gid, :book, :chapter, :vstart, :vend, :ws, :we, :uid)
            ");
            $stmt->execute([
                'gid' => $groupId,
                'book' => $bookId,
                'chapter' => $chapter,
                'vstart' => $verseStart,
                'vend' => $verseEnd ?: null,
                'ws' => $weekStart->format('Y-m-d'),
                'we' => $weekEnd->format('Y-m-d'),
                'uid' => (int)$this->app->auth()->currentUser()['id'],
            ]);
            $this->redirect('/bible/adventures/assignments?success=Saved');
        } catch (\Throwable $e) {
            $this->view('bible/games/assignments', [
                'groups' => $this->memoryGroups(),
                'books' => $this->books,
                'assignments' => $this->listAssignments(),
                'error' => 'Unable to save assignment: ' . $e->getMessage(),
                'success' => null,
                'csrfToken' => $this->csrfToken(),
                'chaptersByBook' => $this->chaptersByBook(),
                'versesByBook' => $this->versesByBookChapter(),
            ], ['title' => 'Bible Adventures - Assignments']);
        }
    }

    /**
     * Handle play.
     * @param string $mode
     * @return void
     */
    public function play(string $mode): void
    {
        $this->ensureAuth();
        $groupId = $this->userGroupId((int)$this->app->auth()->currentUser()['id']);
        $assignment = $groupId ? $this->currentAssignment($groupId) : null;
        $this->view('bible/games/play', [
            'mode' => $mode,
            'assignment' => $assignment,
            'books' => $this->books,
            'groupId' => $groupId,
        ], ['title' => 'Play: ' . ucfirst(str_replace('-', ' ', $mode))]);
    }

    /**
     * Handle attempt.
     * @return void
     */
    public function attempt(): void
    {
        $this->ensureAuth();
        $this->validateCsrfToken();
        $input = $this->request->input();
        if (empty($input)) {
            $json = file_get_contents('php://input');
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                $input = $decoded;
            }
        }
        $userId = (int)$this->app->auth()->currentUser()['id'];
        $assignmentId = (int)($input['assignment_id'] ?? 0);
        $mode = trim((string)($input['mode'] ?? ''));
        $score = (int)($input['score'] ?? 0);
        $accuracy = (float)($input['accuracy_pct'] ?? 0);
        $timeMs = (int)($input['time_ms'] ?? 0);
        $detail = $input['detail_json'] ?? null;
        if ($assignmentId <= 0 || $mode === '') {
            $this->json(['error' => 'Invalid payload'], 422);
            return;
        }
        $assignment = $this->findAssignment($assignmentId);
        if (!$assignment) {
            $this->json(['error' => 'Assignment not found'], 404);
            return;
        }
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO bible_memory_attempts (user_id, assignment_id, mode, score, accuracy_pct, time_ms, detail_json)
                VALUES (:uid, :aid, :mode, :score, :acc, :t, :detail)
            ");
            $stmt->execute([
                'uid' => $userId,
                'aid' => $assignmentId,
                'mode' => $mode,
                'score' => $score,
                'acc' => $accuracy,
                't' => $timeMs,
                'detail' => $detail ? json_encode($detail) : null,
            ]);
            $this->updateStreak($userId);
            $this->json(['ok' => true]);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to record attempt'], 500);
        }
    }

    /**
     * Handle dashboards.
     * @return void
     */
    public function dashboards(): void
    {
        $this->ensureManager();
        $summary = $this->leaderboardSummary();
        $this->view('bible/games/dashboards', [
            'leaderboards' => $summary['leaderboards'],
            'weeklyAssignments' => $summary['assignments'],
        ], ['title' => 'Bible Adventures - Dashboards']);
    }

    /**
     * Handle progress.
     * @return void
     */
    public function progress(): void
    {
        $this->ensureManager();
        $attempts = $this->recentAttempts();
        $streaks = $this->streaks();
        $badges = $this->badgeSummary();
        $this->view('bible/games/progress', [
            'attempts' => $attempts,
            'streaks' => $streaks,
            'badges' => $badges,
        ], ['title' => 'Bible Adventures - User Progress']);
    }

    /**
     * Handle attemptsExport.
     * @return void
     */
    public function attemptsExport(): void
    {
        $this->ensureManager();
        $data = $this->recentAttempts(500);
        $this->view('bible/games/attempts_export', [
            'attempts' => $data,
        ], ['title' => 'Bible Adventures - Attempts Export']);
    }

    /**
     * Handle chapters.
     * @param int $bookId
     * @return void
     */
    public function chapters(int $bookId): void
    {
        $this->ensureAuth();
        $bookId = (int)$bookId;
        if ($bookId <= 0) {
            $this->json(['error' => 'Invalid book'], 422);
            return;
        }
        try {
            $stmt = $this->pdo->prepare("SELECT DISTINCT chapter FROM bible_verses_kjv WHERE book = :b ORDER BY chapter ASC");
            $stmt->execute(['b' => $bookId]);
            $chapters = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
            $this->json(['chapters' => $chapters]);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to load chapters'], 500);
        }
    }

    /**
     * Handle verses.
     * @param int $bookId
     * @param int $chapter
     * @return void
     */
    public function verses(int $bookId, int $chapter): void
    {
        $this->ensureAuth();
        $bookId = (int)$bookId;
        $chapter = (int)$chapter;
        if ($bookId <= 0 || $chapter <= 0) {
            $this->json(['error' => 'Invalid reference'], 422);
            return;
        }
        try {
            $stmt = $this->pdo->prepare("SELECT verse FROM bible_verses_kjv WHERE book = :b AND chapter = :c ORDER BY verse ASC");
            $stmt->execute(['b' => $bookId, 'c' => $chapter]);
            $verses = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
            $this->json(['verses' => $verses]);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to load verses'], 500);
        }
    }

    // --- Book Order game ---
    /**
     * Handle bookOrder.
     * @return void
     */
    public function bookOrder(): void
    {
        $this->ensureAuth();
        $userId = (int)$this->app->auth()->currentUser()['id'];
        $groupId = $this->userGroupId($userId);
        // Player view: show all active configs (group only for stats)
        $configs = $this->loadBookOrderConfigsForPlayer();
        $isManager = $this->isManagerRole($userId);

        $this->view('bible/games/book_order', [
            'groupId' => $groupId,
            'configs' => $configs,
            'groupCategory' => $this->userGroupCategory($groupId),
            'isManager' => $isManager,
        ], ['title' => 'Book Order']);
    }

    /**
     * Handle bookOrderStart.
     * @return void
     */
    public function bookOrderStart(): void
    {
        try {
            $this->ensureAuth();
            $userId = (int)$this->app->auth()->currentUser()['id'];

            $input = $this->request->input();
            if (empty($input)) {
                $json = file_get_contents('php://input');
                $decoded = json_decode($json, true);
                if (is_array($decoded)) {
                    $input = $decoded;
                }
            }
            $configId = (int)($input['config_id'] ?? 0);
            if ($configId <= 0) {
                $this->json(['error' => 'Missing or invalid config_id'], 422);
                return;
            }

            $config = $this->findBookOrderConfig($configId);
            if (!$config || !(int)$config['is_active']) {
                $this->json(['error' => 'Game configuration not available'], 404);
                return;
            }

        $books = $this->bookOrderBooks($config['testament_scope']);
        if (count($books) === 0) {
            $scope = strtoupper((string)$config['testament_scope']);
            $this->json(['error' => "No books available for scope {$scope}. Ensure canonical_order is populated and testament values match the scope."], 500);
            return;
        }

            $min = max(1, (int)$config['min_books']);
            $max = max($min, (int)$config['max_books']);
            $count = random_int($min, $max);
            if ($count > count($books)) {
                $count = count($books);
            }

            $selection = $this->pickBooks($books, $count);
            $correctOrder = $this->sortedByCanonical($selection);
            $shuffled = $selection;
            shuffle($shuffled);

            $roundId = bin2hex(random_bytes(16));
            $timeLimit = $config['time_limit_seconds'] ? (int)$config['time_limit_seconds'] : null;

            $_SESSION['book_order_rounds'] = $_SESSION['book_order_rounds'] ?? [];
            $_SESSION['book_order_rounds'][$roundId] = [
                'user_id' => $userId,
                'config_id' => $configId,
                'books' => array_map(function ($b, $idx) {
                    return [
                        'id' => (int)$b['id'],
                        'name' => $b['name'],
                        'correct_position' => $idx + 1,
                    ];
                }, $correctOrder, array_keys($correctOrder)),
                'correct_order_ids' => array_map(fn($b) => (int)$b['id'], $correctOrder),
                'started_at' => time(),
                'time_limit_seconds' => $timeLimit,
            ];

            $payloadBooks = array_map(fn($b) => [
                'id' => (int)$b['id'],
                'name' => $b['name'],
            ], $shuffled);

            $this->json([
                'round_id' => $roundId,
                'books' => $payloadBooks,
                'time_limit_seconds' => $timeLimit,
                'total_books' => count($payloadBooks),
            ]);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Start failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Handle bookOrderSubmit.
     * @return void
     */
    public function bookOrderSubmit(): void
    {
        try {
            $this->ensureAuth();
            $userId = (int)$this->app->auth()->currentUser()['id'];
            $input = $this->request->input();
            if (empty($input)) {
                $json = file_get_contents('php://input');
                $decoded = json_decode($json, true);
                if (is_array($decoded)) {
                    $input = $decoded;
                }
            }

            $roundId = trim((string)($input['round_id'] ?? ''));
            $orderedIds = $input['ordered_book_ids'] ?? [];
            $hintsUsed = (int)($input['hints_used'] ?? 0);

            if ($roundId === '' || !is_array($orderedIds)) {
                $this->json(['error' => 'Invalid payload'], 422);
                return;
            }

            $rounds = $_SESSION['book_order_rounds'] ?? [];
            $round = $rounds[$roundId] ?? null;
            if (!$round || (int)$round['user_id'] !== $userId) {
                $this->json(['error' => 'Round not found or expired'], 404);
                return;
            }

            $submitted = array_values(array_map('intval', $orderedIds));
            $correctIds = $round['correct_order_ids'];
            $total = count($correctIds);
            if ($total === 0) {
                $this->json(['error' => 'Round data incomplete'], 500);
                return;
            }
            sort($submitted);
            $expectedSorted = $correctIds;
            sort($expectedSorted);
            if ($submitted !== $expectedSorted) {
                $this->json(['error' => 'Submitted books do not match the round set'], 422);
                return;
            }
            $submitted = array_values($orderedIds);

            $elapsed = max(0, time() - (int)$round['started_at']);
            $timeLimit = $round['time_limit_seconds'];
            if ($timeLimit !== null && $elapsed > $timeLimit) {
                $elapsed = $timeLimit;
            }

            $correctPositions = 0;
            foreach ($submitted as $idx => $bookId) {
                $correct = $correctIds[$idx] ?? null;
                if ($correct !== null && (int)$bookId === (int)$correct) {
                    $correctPositions++;
                }
            }

            $score = $this->scoreBookOrder($correctPositions, $total, $elapsed, $hintsUsed, $timeLimit);
            $isPerfect = $correctPositions === $total;

            try {
                $stmt = $this->pdo->prepare("
                    INSERT INTO game_book_order_results
                        (user_id, config_id, total_books, correct_positions, time_taken_seconds, hints_used, score, played_at)
                    VALUES
                        (:uid, :cid, :total, :correct, :time_s, :hints, :score, NOW())
                ");
                $stmt->execute([
                    'uid' => $userId,
                    'cid' => (int)$round['config_id'],
                    'total' => $total,
                    'correct' => $correctPositions,
                    'time_s' => $elapsed,
                    'hints' => $hintsUsed,
                    'score' => $score,
                ]);
            } catch (\Throwable $e) {
                // ignore persistence errors to not break UX
            }

            unset($_SESSION['book_order_rounds'][$roundId]);

            $this->json([
                'correct_positions' => $correctPositions,
                'total_books' => $total,
                'time_taken_seconds' => $elapsed,
                'score' => $score,
                'is_perfect' => $isPerfect,
                'correct_order' => array_map(function ($id) {
                    return $this->bookNameById((int)$id);
                }, $correctIds),
            ]);
        } catch (\Throwable $e) {
            $this->json(['error' => 'Submit failed: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Handle bookOrderAdmin.
     * @return void
     */
    public function bookOrderAdmin(): void
    {
        $this->ensureManager();
        $configs = $this->loadAllBookOrderConfigs();
        $this->view('bible/games/book_order_admin', [
            'configs' => $configs,
            'error' => $this->request->query('error'),
            'success' => $this->request->query('success'),
            'csrfToken' => $this->csrfToken(),
        ], ['title' => 'Book Order - Admin']);
    }

    /**
     * Handle bookOrderStoreConfig.
     * @return void
     */
    public function bookOrderStoreConfig(): void
    {
        $this->ensureManager();
        $this->validateCsrfToken();
        $input = $this->request->input();
        $name = trim((string)($input['name'] ?? ''));
        $key = trim((string)($input['difficulty_key'] ?? ''));
        $scope = strtoupper((string)($input['testament_scope'] ?? 'FULL'));
        $min = (int)($input['min_books'] ?? 5);
        $max = (int)($input['max_books'] ?? $min);
        $timeLimit = $input['time_limit_seconds'] === '' ? null : (int)$input['time_limit_seconds'];
        $hints = isset($input['hints_enabled']) ? 1 : 0;
        $active = isset($input['is_active']) ? 1 : 0;
        $allowed = strtoupper((string)($input['allowed_group'] ?? 'ALL'));

        if ($name === '' || $key === '') {
            $this->redirect('/bible/adventures/book-order/admin?error=Name and key are required');
        }
        if ($min <= 0) {
            $min = 1;
        }
        if ($max < $min) {
            $max = $min;
        }
        if (!in_array($scope, ['OT','NT','FULL'], true)) {
            $scope = 'FULL';
        }
        if (!in_array($allowed, ['YOUTH','TEEN','ADULT','ALL'], true)) {
            $allowed = 'ALL';
        }

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO game_book_order_config
                    (name, difficulty_key, testament_scope, min_books, max_books, time_limit_seconds, hints_enabled, is_active, allowed_group)
                VALUES
                    (:name, :dkey, :scope, :minb, :maxb, :tlimit, :hints, :active, :allowed)
            ");
            $stmt->execute([
                'name' => $name,
                'dkey' => $key,
                'scope' => $scope,
                'minb' => $min,
                'maxb' => $max,
                'tlimit' => $timeLimit,
                'hints' => $hints,
                'active' => $active,
                'allowed' => $allowed,
            ]);
            $this->redirect('/bible/adventures/book-order/admin?success=Saved');
        } catch (\Throwable $e) {
            $this->redirect('/bible/adventures/book-order/admin?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle bookOrderUpdateConfig.
     * @param int $id
     * @return void
     */
    public function bookOrderUpdateConfig(int $id): void
    {
        $this->ensureManager();
        $this->validateCsrfToken();
        $id = (int)$id;
        $input = $this->request->input();
        $name = trim((string)($input['name'] ?? ''));
        $key = trim((string)($input['difficulty_key'] ?? ''));
        $scope = strtoupper((string)($input['testament_scope'] ?? 'FULL'));
        $min = (int)($input['min_books'] ?? 5);
        $max = (int)($input['max_books'] ?? $min);
        $timeLimit = $input['time_limit_seconds'] === '' ? null : (int)$input['time_limit_seconds'];
        $hints = isset($input['hints_enabled']) ? 1 : 0;
        $active = isset($input['is_active']) ? 1 : 0;
        $allowed = strtoupper((string)($input['allowed_group'] ?? 'ALL'));

        if ($name === '' || $key === '') {
            $this->redirect('/bible/adventures/book-order/admin?error=Name and key are required');
        }
        if ($min <= 0) {
            $min = 1;
        }
        if ($max < $min) {
            $max = $min;
        }
        if (!in_array($scope, ['OT','NT','FULL'], true)) {
            $scope = 'FULL';
        }
        if (!in_array($allowed, ['YOUTH','TEEN','ADULT','ALL'], true)) {
            $allowed = 'ALL';
        }

        try {
            $stmt = $this->pdo->prepare("
                UPDATE game_book_order_config
                SET name = :name,
                    difficulty_key = :dkey,
                    testament_scope = :scope,
                    min_books = :minb,
                    max_books = :maxb,
                    time_limit_seconds = :tlimit,
                    hints_enabled = :hints,
                    is_active = :active,
                    allowed_group = :allowed
                WHERE id = :id
            ");
            $stmt->execute([
                'name' => $name,
                'dkey' => $key,
                'scope' => $scope,
                'minb' => $min,
                'maxb' => $max,
                'tlimit' => $timeLimit,
                'hints' => $hints,
                'active' => $active,
                'allowed' => $allowed,
                'id' => $id,
            ]);
            $this->redirect('/bible/adventures/book-order/admin?success=Updated');
        } catch (\Throwable $e) {
            $this->redirect('/bible/adventures/book-order/admin?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle bookOrderToggleConfig.
     * @param int $id
     * @return void
     */
    public function bookOrderToggleConfig(int $id): void
    {
        $this->ensureManager();
        $this->validateCsrfToken();
        $id = (int)$id;
        try {
            $stmt = $this->pdo->prepare("UPDATE game_book_order_config SET is_active = IF(is_active = 1, 0, 1) WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $this->redirect('/bible/adventures/book-order/admin?success=Toggled');
        } catch (\Throwable $e) {
            $this->redirect('/bible/adventures/book-order/admin?error=' . urlencode($e->getMessage()));
        }
    }

    /**
     * Handle bookOrderResults.
     * @return void
     */
    public function bookOrderResults(): void
    {
        $this->ensureManager();
        $summary = $this->bookOrderSummary();
        $topScores = $this->bookOrderTopScores();
        $recent = $this->bookOrderRecentResults();
        $configStats = $this->bookOrderConfigStats();

        $this->view('bible/games/book_order_results', [
            'summary' => $summary,
            'topScores' => $topScores,
            'recent' => $recent,
            'configStats' => $configStats,
        ], ['title' => 'Book Order - Results']);
    }


    private function ensureAuth(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }
    }

    private function ensureManager(): void
    {
        $this->ensureAuth();
        $auth = $this->app->auth();
        $userId = (int)$auth->currentUser()['id'];
        $allowed = ['administrator', 'teacher', 'secretary', 'pastor'];
        foreach ($allowed as $role) {
            if ($auth->hasRole($userId, $role)) {
                return;
            }
        }
        $this->abort(403, 'You do not have permission to manage Bible Games assignments.');
    }

    private function loadBooks(): array
    {
        try {
            $stmt = $this->pdo->query("SELECT id, book AS name FROM books_of_the_bible ORDER BY id ASC");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function memoryGroups(): array
    {
        try {
            $stmt = $this->pdo->query("SELECT id, name FROM bible_memory_groups WHERE is_active = 1 ORDER BY name");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function userGroupCategory(?int $groupId): string
    {
        if (!$groupId) {
            return 'ALL';
        }
        try {
            $stmt = $this->pdo->prepare("SELECT name FROM bible_memory_groups WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $groupId]);
            $name = strtolower((string)$stmt->fetchColumn());
        } catch (\Throwable $e) {
            $name = '';
        }
        if (str_contains($name, 'junior') || str_contains($name, 'youth')) {
            return 'YOUTH';
        }
        if (str_contains($name, 'teen') || str_contains($name, 'student')) {
            return 'TEEN';
        }
        return 'ADULT';
    }

    private function loadBookOrderConfigs(string $groupCategory): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT *
                FROM game_book_order_config
                WHERE is_active = 1
                AND (allowed_group = 'ALL' OR allowed_group = :grp)
            ");
            $stmt->execute(['grp' => $groupCategory]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return $this->sortConfigsNaturally($rows);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function loadBookOrderConfigsForPlayer(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT *
                FROM game_book_order_config
                WHERE is_active = 1
            ");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return $this->sortConfigsNaturally($rows);
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function sortConfigsNaturally(array $rows): array
    {
        foreach ($rows as &$r) {
            $r['_level_num'] = $this->extractLevelNumber($r);
        }
        unset($r);
        usort($rows, function ($a, $b) {
            $aN = $a['_level_num'];
            $bN = $b['_level_num'];
            if ($aN !== $bN) {
                return $aN <=> $bN;
            }
            if ((int)$a['min_books'] !== (int)$b['min_books']) {
                return (int)$a['min_books'] <=> (int)$b['min_books'];
            }
            return strcasecmp((string)$a['name'], (string)$b['name']);
        });
        return array_values($rows);
    }

    private function loadAllBookOrderConfigs(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT *
                FROM game_book_order_config
                ORDER BY name ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function bookOrderSummary(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT COUNT(*) AS plays,
                       AVG(score) AS avg_score,
                       AVG(correct_positions/NULLIF(total_books,0)) AS avg_accuracy,
                       AVG(time_taken_seconds) AS avg_time
                FROM game_book_order_results
            ");
            $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
            return [
                'plays' => (int)($row['plays'] ?? 0),
                'avg_score' => (float)($row['avg_score'] ?? 0),
                'avg_accuracy' => (float)($row['avg_accuracy'] ?? 0),
                'avg_time' => (float)($row['avg_time'] ?? 0),
            ];
        } catch (\Throwable $e) {
            return ['plays' => 0, 'avg_score' => 0, 'avg_accuracy' => 0, 'avg_time' => 0];
        }
    }

    private function bookOrderTopScores(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT r.*, u.username, c.name AS config_name
                FROM game_book_order_results r
                LEFT JOIN users u ON u.id = r.user_id
                LEFT JOIN game_book_order_config c ON c.id = r.config_id
                ORDER BY r.score DESC, r.time_taken_seconds ASC
                LIMIT 25
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function bookOrderRecentResults(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT r.*, u.username, c.name AS config_name
                FROM game_book_order_results r
                LEFT JOIN users u ON u.id = r.user_id
                LEFT JOIN game_book_order_config c ON c.id = r.config_id
                ORDER BY r.played_at DESC
                LIMIT 50
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function bookOrderConfigStats(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT c.id, c.name, c.testament_scope, c.allowed_group,
                       COUNT(r.id) AS plays,
                       AVG(r.score) AS avg_score,
                       AVG(r.correct_positions/NULLIF(r.total_books,0)) AS avg_accuracy,
                       MIN(r.time_taken_seconds) AS best_time
                FROM game_book_order_config c
                LEFT JOIN game_book_order_results r ON r.config_id = c.id
                GROUP BY c.id, c.name, c.testament_scope, c.allowed_group
                ORDER BY plays DESC, c.name ASC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function findBookOrderConfig(int $configId): ?array
    {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM game_book_order_config WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $configId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $row['_level_num'] = $this->extractLevelNumber($row);
            }
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function isConfigAllowedForGroup(array $config, string $groupCategory): bool
    {
        if (!$config) {
            return false;
        }
        $allowed = strtoupper((string)$config['allowed_group']);
        return $allowed === 'ALL' || $allowed === $groupCategory;
    }

    private function bookOrderBooks(string $scope): array
    {
        $scope = strtoupper(trim($scope));
        $conditions = [];
        if ($scope === 'OT') {
            $conditions[] = "UPPER(TRIM(testament)) LIKE 'OT%' OR UPPER(TRIM(testament)) LIKE 'OLD%'";
        } elseif ($scope === 'NT') {
            $conditions[] = "UPPER(TRIM(testament)) LIKE 'NT%' OR UPPER(TRIM(testament)) LIKE 'NEW%'";
        }
        $where = $conditions ? ('WHERE (' . implode(') AND (', $conditions) . ')') : '';
        try {
            $sql = "
                SELECT id,
                       book AS name,
                       COALESCE(NULLIF(canonical_order, 0), id) AS canonical_order
                FROM books_of_the_bible
                $where
                ORDER BY canonical_order ASC, id ASC
            ";
            $stmt = $this->pdo->query($sql);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return $rows;
        } catch (\Throwable $e) {
            try {
                $stmt = $this->pdo->query("
                    SELECT id, book AS name, id AS canonical_order
                    FROM books_of_the_bible
                    $where
                    ORDER BY id ASC
                ");
                return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (\Throwable $ignored) {
                return [];
            }
        }
    }

    private function pickBooks(array $books, int $count): array
    {
        shuffle($books);
        return array_slice($books, 0, $count);
    }

    private function sortedByCanonical(array $books): array
    {
        usort($books, function ($a, $b) {
            return ((int)$a['canonical_order'] <=> (int)$b['canonical_order']) ?: ((int)$a['id'] <=> (int)$b['id']);
        });
        return $books;
    }

    private function scoreBookOrder(int $correct, int $total, int $timeSeconds, int $hints, ?int $timeLimit): int
    {
        if ($total <= 0) {
            return 0;
        }
        $accuracy = $correct / $total;
        $base = (int)round($accuracy * 1000);
        $limit = $timeLimit ?? max(30, $timeSeconds);
        $timePenalty = (int)round(($timeSeconds / max(1, $limit)) * 300);
        $hintPenalty = $hints * 15;
        $score = $base - $timePenalty - $hintPenalty;
        return max(0, $score);
    }

    private function bookNameById(int $bookId): array
    {
        try {
            $stmt = $this->pdo->prepare("SELECT id, book AS name FROM books_of_the_bible WHERE id = :id LIMIT 1");
            $stmt->execute(['id' => $bookId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                return ['id' => (int)$row['id'], 'name' => $row['name']];
            }
        } catch (\Throwable $e) {
        }
        return ['id' => $bookId, 'name' => 'Book #' . $bookId];
    }

    private function isManagerRole(int $userId): bool
    {
        $auth = $this->app->auth();
        foreach (['administrator', 'teacher', 'secretary', 'pastor'] as $role) {
            if ($auth->hasRole($userId, $role)) {
                return true;
            }
        }
        return false;
    }

    private function extractLevelNumber(array $config): int
    {
        $candidates = [(string)($config['name'] ?? ''), (string)($config['difficulty_key'] ?? '')];
        foreach ($candidates as $text) {
            if (preg_match('/level\\s*(\\d+)/i', $text, $m)) {
                return (int)$m[1];
            }
        }
        // fallback: use min_books as ordering hint
        return (int)($config['min_books'] ?? 0);
    }

    private function userGroupId(int $userId): ?int
    {
        try {
            $stmt = $this->pdo->prepare("SELECT group_id FROM user_memory_groups WHERE user_id = :uid LIMIT 1");
            $stmt->execute(['uid' => $userId]);
            $gid = $stmt->fetchColumn();
            return $gid ? (int)$gid : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function currentAssignment(int $groupId): ?array
    {
        try {
            $today = (new DateTimeImmutable('today'))->format('Y-m-d');
            $sql = "
                SELECT a.*, g.name AS group_name
                FROM bible_memory_assignments a
                JOIN bible_memory_groups g ON g.id = a.group_id
                WHERE a.group_id = :gid AND :today BETWEEN a.week_start AND a.week_end
                ORDER BY a.week_start DESC
                LIMIT 1
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute(['gid' => $groupId, 'today' => $today]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }
            $row['verse_text'] = $this->loadVerseText((int)$row['verse_book_id'], (int)$row['verse_chapter'], (int)$row['verse_start_verse'], (int)($row['verse_end_verse'] ?: $row['verse_start_verse']));
            return $row;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function loadVerseText(int $bookId, int $chapter, int $verseStart, int $verseEnd): string
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT verse, text
                FROM bible_verses_kjv
                WHERE book = :book AND chapter = :chapter AND verse BETWEEN :vstart AND :vend
                ORDER BY verse ASC
            ");
            $stmt->execute([
                'book' => $bookId,
                'chapter' => $chapter,
                'vstart' => $verseStart,
                'vend' => $verseEnd,
            ]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $text = [];
            foreach ($rows as $row) {
                $text[] = (int)$row['verse'] . ' ' . ($row['text'] ?? '');
            }
            return trim(implode(' ', $text));
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function listAssignments(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT a.*, g.name AS group_name, u.username AS creator
                FROM bible_memory_assignments a
                JOIN bible_memory_groups g ON g.id = a.group_id
                LEFT JOIN users u ON u.id = a.created_by
                ORDER BY a.week_start DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function findAssignment(int $assignmentId): ?array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT a.*, g.name AS group_name
                FROM bible_memory_assignments a
                JOIN bible_memory_groups g ON g.id = a.group_id
                WHERE a.id = :id
                LIMIT 1
            ");
            $stmt->execute(['id' => $assignmentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $row['verse_text'] = $this->loadVerseText((int)$row['verse_book_id'], (int)$row['verse_chapter'], (int)$row['verse_start_verse'], (int)($row['verse_end_verse'] ?: $row['verse_start_verse']));
            }
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function updateStreak(int $userId): void
    {
        try {
            $stmt = $this->pdo->prepare("SELECT current_streak, longest_streak, last_completed_at FROM bible_memory_streaks WHERE user_id = :uid LIMIT 1");
            $stmt->execute(['uid' => $userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $today = new DateTimeImmutable('today');
            $yesterday = $today->modify('-1 day');
            $current = 0;
            $longest = 0;
            $last = null;
            if ($row) {
                $current = (int)$row['current_streak'];
                $longest = (int)$row['longest_streak'];
                $last = $row['last_completed_at'] ? new DateTimeImmutable($row['last_completed_at']) : null;
            }
            if ($last && $last->format('Y-m-d') === $today->format('Y-m-d')) {
                // already counted today
            } elseif ($last && $last->format('Y-m-d') === $yesterday->format('Y-m-d')) {
                $current += 1;
            } else {
                $current = 1;
            }
            if ($current > $longest) {
                $longest = $current;
            }
            $stmt = $this->pdo->prepare("
                INSERT INTO bible_memory_streaks (user_id, current_streak, longest_streak, last_completed_at)
                VALUES (:uid, :c, :l, :d)
                ON DUPLICATE KEY UPDATE
                    current_streak = :c2,
                    longest_streak = :l2,
                    last_completed_at = :d2
            ");
            $stmt->execute([
                'uid' => $userId,
                'c' => $current,
                'l' => $longest,
                'd' => $today->format('Y-m-d'),
                'c2' => $current,
                'l2' => $longest,
                'd2' => $today->format('Y-m-d'),
            ]);
        } catch (\Throwable $e) {
            // ignore streak failures
        }
    }

    private function leaderboardSummary(): array
    {
        $result = [
            'leaderboards' => [],
            'assignments' => [],
        ];
        try {
            $today = (new DateTimeImmutable('today'))->format('Y-m-d');
            $stmt = $this->pdo->prepare("
                SELECT a.id, a.group_id, g.name AS group_name, a.week_start, a.week_end
                FROM bible_memory_assignments a
                JOIN bible_memory_groups g ON g.id = a.group_id
                WHERE :today BETWEEN a.week_start AND a.week_end
            ");
            $stmt->execute(['today' => $today]);
            $assignments = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $result['assignments'] = $assignments;
            foreach ($assignments as $assignment) {
                $lb = $this->leaderboardForAssignment((int)$assignment['id']);
                $result['leaderboards'][] = [
                    'assignment' => $assignment,
                    'entries' => $lb,
                ];
            }
        } catch (\Throwable $e) {
        }
        return $result;
    }

    private function leaderboardForAssignment(int $assignmentId): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT u.username, a.user_id,
                       SUM(a.score) AS total_score,
                       MIN(a.time_ms) AS best_time_ms,
                       AVG(a.accuracy_pct) AS avg_accuracy
                FROM bible_memory_attempts a
                JOIN users u ON u.id = a.user_id
                WHERE a.assignment_id = :aid
                GROUP BY a.user_id, u.username
                ORDER BY total_score DESC, best_time_ms ASC
                LIMIT 25
            ");
            $stmt->execute(['aid' => $assignmentId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function recentAttempts(int $limit = 200): array
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT a.*, u.username, g.name AS group_name, assign.week_start, assign.week_end
                FROM bible_memory_attempts a
                JOIN users u ON u.id = a.user_id
                JOIN bible_memory_assignments assign ON assign.id = a.assignment_id
                JOIN bible_memory_groups g ON g.id = assign.group_id
                ORDER BY a.created_at DESC
                LIMIT :lim
            ");
            $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function streaks(): array
    {
        try {
            $stmt = $this->pdo->query("
                SELECT s.*, u.username
                FROM bible_memory_streaks s
                JOIN users u ON u.id = s.user_id
                ORDER BY s.current_streak DESC, s.longest_streak DESC
            ");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function chaptersByBook(): array
    {
        $map = [];
        try {
            $stmt = $this->pdo->query("SELECT DISTINCT book, chapter FROM bible_verses_kjv ORDER BY book ASC, chapter ASC");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $b = (int)$row['book'];
                $c = (int)$row['chapter'];
                $map[$b][] = $c;
            }
        } catch (\Throwable $e) {
        }
        return $map;
    }

    private function versesByBookChapter(): array
    {
        $map = [];
        try {
            $stmt = $this->pdo->query("SELECT book, chapter, verse FROM bible_verses_kjv ORDER BY book ASC, chapter ASC, verse ASC");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $b = (int)$row['book'];
                $c = (int)$row['chapter'];
                $v = (int)$row['verse'];
                $map[$b][$c][] = $v;
            }
        } catch (\Throwable $e) {
        }
        return $map;
    }

    private function badgeSummary(): array
    {
        $badges = [];
        try {
            // Streak badges
            $streaks = $this->streaks();
            foreach ($streaks as $s) {
                $uid = (int)$s['user_id'];
                $badges[$uid] = $badges[$uid] ?? [];
                $cs = (int)$s['current_streak'];
                if ($cs >= 30) $badges[$uid][] = 'Streak 30';
                elseif ($cs >= 14) $badges[$uid][] = 'Streak 14';
                elseif ($cs >= 7) $badges[$uid][] = 'Streak 7';
                elseif ($cs >= 3) $badges[$uid][] = 'Streak 3';
            }

            // Accuracy badge
            $stmt = $this->pdo->query("
                SELECT user_id, AVG(accuracy_pct) AS avg_acc
                FROM bible_memory_attempts
                GROUP BY user_id
            ");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ((float)$row['avg_acc'] >= 90) {
                    $uid = (int)$row['user_id'];
                    $badges[$uid] = $badges[$uid] ?? [];
                    $badges[$uid][] = 'Sharpshooter (90%+)';
                }
            }

            // All modes this week
            $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
            $stmt = $this->pdo->prepare("
                SELECT a.user_id, aa.id AS assignment_id, COUNT(DISTINCT a.mode) AS modes_played
                FROM bible_memory_attempts a
                JOIN bible_memory_assignments aa ON aa.id = a.assignment_id
                WHERE :today BETWEEN aa.week_start AND aa.week_end
                GROUP BY a.user_id, aa.id
            ");
            $stmt->execute(['today' => $today]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                if ((int)$row['modes_played'] >= 3) {
                    $uid = (int)$row['user_id'];
                    $badges[$uid] = $badges[$uid] ?? [];
                    $badges[$uid][] = 'All Modes This Week';
                }
            }
        } catch (\Throwable $e) {
        }
        return $badges;
    }
}
