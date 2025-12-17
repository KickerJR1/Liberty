<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers\Pastor;

use App\Core\App;
use App\Core\Controller;
use App\Services\BibleAnalyticsService;
use App\Support\AccessLevel;
use DateInterval;
use DateTimeImmutable;

class BibleAnalyticsController extends Controller
{
    private BibleAnalyticsService $analytics;
    private bool $bibleEnabled;

    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->ensureAuthorized();
        $this->bibleEnabled = (bool)$app->settings()->get('bible_enabled', true);
        if (!$this->bibleEnabled) {
            $this->abort(404);
        }
        $this->analytics = new BibleAnalyticsService($app->pdo(), $app->auth());
    }

    public function index(): void
    {
        [$start, $end, $range] = $this->resolveRange();
        $actionFilter = $this->normalizedActionFilter();
        $action = $actionFilter === 'all' ? null : $actionFilter;

        $summary = $this->analytics->actionCounts($start, $end);
        $topBooks = $this->analytics->topBooks($start, $end, 5, $action);
        $topChapters = $this->analytics->topChapters($start, $end, 5, $action);
        $searches = $this->analytics->popularSearches($start, $end, 8);
        $timeline = $this->analytics->timeline($start, $end, $action);
        $aiSearches = $this->analytics->recentAiSearches($start, $end, 8);

        $this->view('pastor/bible_analytics/index', [
            'summary' => $summary,
            'topBooks' => $topBooks,
            'topChapters' => $topChapters,
            'searches' => $searches,
            'timeline' => $timeline,
            'aiSearches' => $aiSearches,
            'currentRange' => $range,
            'filters' => [
                'range' => $range,
                'start' => $start->format('Y-m-d'),
                'end' => $end->format('Y-m-d'),
                'action' => $actionFilter,
            ],
            'rangeOptions' => [
                '7d' => 'Last 7 Days',
                '30d' => 'Last 30 Days',
                '90d' => 'Last 90 Days',
                'custom' => 'Custom Range',
            ],
            'actionOptions' => [
                'all' => 'All Activity',
                'view_chapter' => 'Chapter Views',
                'search' => 'Searches',
                'add_note' => 'Notes Added',
                'add_bookmark' => 'Bookmarks Added',
                'mark_progress' => 'Progress Updates',
                'ai_search' => 'AI Searches',
            ],
        ], [
            'title' => 'Bible Analytics',
            'isAdminPage' => true,
        ]);
    }

    private function resolveRange(): array
    {
        $range = (string)$this->request->query('range', '7d');
        $range = array_key_exists($range, [
            '7d' => true,
            '30d' => true,
            '90d' => true,
            'custom' => true,
        ]) ? $range : '7d';

        $end = new DateTimeImmutable('today 23:59:59');
        $start = match ($range) {
            '30d' => $end->sub(new DateInterval('P29D'))->setTime(0, 0),
            '90d' => $end->sub(new DateInterval('P89D'))->setTime(0, 0),
            'custom' => $this->customStart($end),
            default => $end->sub(new DateInterval('P6D'))->setTime(0, 0),
        };

        if ($range !== 'custom') {
            return [$start, $end, $range];
        }

        return [$start, $this->customEnd($end), $range];
    }

    private function customStart(DateTimeImmutable $fallbackEnd): DateTimeImmutable
    {
        $startInput = trim((string)$this->request->query('start', ''));
        if ($startInput === '') {
            return $fallbackEnd->setTime(0, 0)->sub(new DateInterval('P6D'));
        }
        try {
            $date = new DateTimeImmutable($startInput . ' 00:00:00');
        } catch (\Throwable $e) {
            return $fallbackEnd->setTime(0, 0)->sub(new DateInterval('P6D'));
        }
        return $date;
    }

    private function customEnd(DateTimeImmutable $fallback): DateTimeImmutable
    {
        $endInput = trim((string)$this->request->query('end', ''));
        if ($endInput === '') {
            return $fallback;
        }
        try {
            $date = new DateTimeImmutable($endInput . ' 23:59:59');
        } catch (\Throwable $e) {
            return $fallback;
        }
        return $date;
    }

    private function normalizedActionFilter(): string
    {
        $action = (string)$this->request->query('action', 'all');
        $valid = ['all', 'view_chapter', 'search', 'add_note', 'add_bookmark', 'mark_progress'];
        return in_array($action, $valid, true) ? $action : 'all';
    }

    private function ensureAuthorized(): void
    {
        $auth = $this->app->auth();
        $user = $auth->currentUser();
        if (!$user) {
            $this->abort(403, 'You do not have permission to view this page.');
        }

        if (!$auth->canAccess('pastor/bible-analytics', AccessLevel::READ)) {
            $this->abort(403, 'You do not have permission to view this page.');
        }
    }
}
