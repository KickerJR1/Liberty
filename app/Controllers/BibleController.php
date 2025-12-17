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
use App\Services\BibleAiSearchService;
use App\Services\BibleAnalyticsService;
use App\Services\BibleService;
use App\Services\BibleUserService;

/**
 * Controller for BibleController.
 */
class BibleController extends Controller
{
    private BibleService $bible;
    private BibleUserService $userBible;
    private BibleAnalyticsService $analytics;
    private BibleAiSearchService $aiSearch;
    private bool $bibleEnabled;
    private bool $canUseAdvancedFeatures;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->bible = new BibleService($app->pdo());
        $this->userBible = new BibleUserService($app->pdo());
        $this->analytics = new BibleAnalyticsService($app->pdo(), $app->auth());
        $this->aiSearch = new BibleAiSearchService($app->pdo());
        $this->bibleEnabled = (bool)$app->settings()->get('bible_enabled', true);
        $this->canUseAdvancedFeatures = $this->determineAdvancedAccess();
        if (!$this->bibleEnabled) {
            $this->abort(404);
        }
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $books = $this->bible->books();
        if (empty($books)) {
            $this->view('bible/index', [
                'books' => [],
                'chapters' => [],
                'verses' => [],
                'selectedBook' => null,
                'selectedChapter' => null,
                'searchTerm' => '',
                'searchResults' => [],
            ], [
                'title' => 'Bible Reference',
            ]);
            return;
        }

        $bookIds = array_column($books, 'id');
        $selectedBook = (int)$this->request->query('book', $bookIds[0]);
        if (!in_array($selectedBook, $bookIds, true)) {
            $selectedBook = $bookIds[0];
        }

        $chapters = $this->bible->chaptersForBook($selectedBook);
        if (empty($chapters)) {
            $chapters = [1];
        }
        $selectedChapter = (int)$this->request->query('chapter', $chapters[0]);
        if (!in_array($selectedChapter, $chapters, true)) {
            $selectedChapter = $chapters[0];
        }

        $verses = $this->bible->verses($selectedBook, $selectedChapter);
        $verseNumbers = array_map('intval', array_column($verses, 'verse'));
        $searchTerm = trim((string)$this->request->query('q', ''));
        $searchResults = $searchTerm !== '' ? $this->bible->search($searchTerm) : [];

        $user = $this->app->auth()->currentUser();
        $notes = $bookmarks = $progress = [];
        if ($user && $this->canUseAdvancedFeatures) {
            $notes = $this->userBible->notes((int)$user['id'], $selectedBook, $selectedChapter);
            $bookmarks = $this->userBible->bookmarks((int)$user['id']);
            $progress = $this->userBible->progress((int)$user['id']);
        }

        if ($selectedBook && $selectedChapter) {
            $this->analytics->recordChapterView($selectedBook, $selectedChapter);
        }
        if ($searchTerm !== '') {
            $this->analytics->recordSearch($searchTerm);
        }

        $this->view('bible/index', [
            'books' => $books,
            'chapters' => $chapters,
            'verses' => $verses,
            'verseNumbers' => $verseNumbers,
            'selectedBook' => $selectedBook,
            'selectedChapter' => $selectedChapter,
            'searchTerm' => $searchTerm,
            'searchResults' => $searchResults,
            'userNotes' => $notes,
            'userBookmarks' => $bookmarks,
            'userProgress' => $progress,
            'isAuthenticated' => $this->app->auth()->isAuthenticated(),
            'canUseAdvancedFeatures' => $this->canUseAdvancedFeatures,
        ], [
            'title' => 'Bible Reference',
        ]);
    }

    /**
     * Handle aiSearch.
     * @return void
     */
    public function aiSearch(): void
    {
        $this->requireAdvancedFeaturesForApi();
        $this->validateCsrfToken();
        $query = trim((string)$this->request->input('query', ''));
        if ($query === '') {
            $this->json(['error' => 'Ask a question or describe what you are looking for.'], 422);
            return;
        }

        try {
            $result = $this->aiSearch->analyze($query);
            $keywords = $this->extractAiKeywords($result);
            $this->analytics->recordAiSearch($query, $keywords);
        } catch (\InvalidArgumentException $e) {
            $this->json(['error' => $e->getMessage()], 422);
            return;
        } catch (\Throwable $e) {
            $this->json(['error' => 'Unable to analyze that request right now. Please try again.'], 500);
            return;
        }

        $this->json($result);
    }

    /**
     * Handle storeNote.
     * @return void
     */
    public function storeNote(): void
    {
        $this->requireAdvancedFeatures($this->request->input());
        $this->validateCsrfToken();
        $input = $this->request->input();
        try {
            $this->userBible->addNote((int)$this->currentUser()['id'], $input);
            $this->analytics->recordNoteAdded(
                (int)($input['book'] ?? 0),
                (int)($input['chapter'] ?? 0),
                (int)($input['verse'] ?? 0)
            );
        } catch (\Throwable $e) {
            $this->redirect($this->buildRedirect($input, $e->getMessage()));
            return;
        }
        $this->redirect($this->buildRedirect($input));
    }

    /**
     * Handle deleteNote.
     * @param int $id
     * @return void
     */
    public function deleteNote(int $id): void
    {
        $this->requireAdvancedFeatures($this->request->input());
        $this->validateCsrfToken();
        $input = $this->request->input();
        $this->userBible->deleteNote((int)$this->currentUser()['id'], $id);
        $this->redirect($this->buildRedirect($input));
    }

    /**
     * Handle storeBookmark.
     * @return void
     */
    public function storeBookmark(): void
    {
        $this->requireAdvancedFeatures($this->request->input());
        $this->validateCsrfToken();
        $input = $this->request->input();
        try {
            $this->userBible->addBookmark((int)$this->currentUser()['id'], $input);
            $this->analytics->recordBookmarkAdded(
                (int)($input['book'] ?? 0),
                (int)($input['chapter'] ?? 0),
                isset($input['verse']) ? (int)$input['verse'] : null
            );
        } catch (\Throwable $e) {
            $this->redirect($this->buildRedirect($input, $e->getMessage()));
            return;
        }
        $this->redirect($this->buildRedirect($input));
    }

    /**
     * Handle deleteBookmark.
     * @param int $id
     * @return void
     */
    public function deleteBookmark(int $id): void
    {
        $this->requireAdvancedFeatures($this->request->input());
        $this->validateCsrfToken();
        $input = $this->request->input();
        $this->userBible->deleteBookmark((int)$this->currentUser()['id'], $id);
        $this->redirect($this->buildRedirect($input));
    }

    /**
     * Handle updateBookmark.
     * @param int $id
     * @return void
     */
    public function updateBookmark(int $id): void
    {
        $this->requireAdvancedFeatures($this->request->input());
        $this->validateCsrfToken();
        $input = $this->request->input();
        try {
            $this->userBible->updateBookmark((int)$this->currentUser()['id'], $id, $input);
        } catch (\Throwable $e) {
            $this->redirect($this->buildRedirect($input, $e->getMessage()));
            return;
        }
        $this->redirect($this->buildRedirect($input));
    }

    /**
     * Handle updateProgress.
     * @return void
     */
    public function updateProgress(): void
    {
        $this->requireAdvancedFeatures($this->request->input());
        $this->validateCsrfToken();
        $book = (int)$this->request->input('book');
        $chapter = (int)$this->request->input('chapter');
        $verse = (int)$this->request->input('verse', 1);
        if ($book > 0 && $chapter > 0) {
            $this->userBible->updateProgress((int)$this->currentUser()['id'], $book, $chapter, $verse ?: 1);
            $this->analytics->recordProgressUpdate($book, $chapter, $verse ?: 1);
        }
        $this->redirect($this->buildRedirect($this->request->input()));
    }

    private function currentUser(): array
    {
        return $this->app->auth()->currentUser() ?? [];
    }

    private function buildRedirect(array $payload, string $error = ''): string
    {
        $book = isset($payload['book']) ? (int)$payload['book'] : null;
        $chapter = isset($payload['chapter']) ? (int)$payload['chapter'] : null;
        $query = [];
        if ($book) {
            $query['book'] = $book;
        }
        if ($chapter) {
            $query['chapter'] = $chapter;
        }
        if ($error !== '') {
            $query['error'] = $error;
        }
        $suffix = $query ? ('?' . http_build_query($query)) : '';
        return '/bible' . $suffix;
    }

    private function extractAiKeywords(array $result): array
    {
        $keywords = [];
        if (!empty($result['themes']) && is_array($result['themes'])) {
            foreach ($result['themes'] as $theme) {
                if (!empty($theme['matches']) && is_array($theme['matches'])) {
                    $keywords = array_merge($keywords, $theme['matches']);
                }
            }
        }
        if (empty($keywords) && !empty($result['verses'])) {
            foreach ($result['verses'] as $verse) {
                if (!empty($verse['book_name'])) {
                    $keywords[] = $verse['book_name'];
                }
            }
        }
        return array_values(array_unique(array_filter($keywords, 'is_string')));
    }

    private function determineAdvancedAccess(): bool
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            return false;
        }

        $user = $auth->currentUser();
        if (!$user) {
            return false;
        }

        return !$auth->hasRole((int)$user['id'], 'guest');
    }

    private function requireAdvancedFeatures(array $redirectPayload): void
    {
        if ($this->canUseAdvancedFeatures) {
            return;
        }

        if (!$this->app->auth()->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        $this->redirect($this->buildRedirect($redirectPayload, 'Advanced Bible tools are not available for this account.'));
    }

    private function requireAdvancedFeaturesForApi(): void
    {
        if ($this->canUseAdvancedFeatures) {
            return;
        }

        $status = $this->app->auth()->isAuthenticated() ? 403 : 401;
        $this->json(['error' => 'Advanced Bible tools require a signed-in account with appropriate access.'], $status);
        exit;
    }
}
