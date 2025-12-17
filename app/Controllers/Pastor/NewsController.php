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
use App\Services\NewsService;
use App\Services\PastorScheduleService;
use App\Support\HtmlSanitizer;

class NewsController extends Controller
{
    private NewsService $news;
    private PastorScheduleService $pastors;

    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->news = new NewsService($app->pdo());
        $this->pastors = new PastorScheduleService($app->pdo());
    }

    public function index(): void
    {
        $this->requireAuth();
        $current = $this->app->auth()->currentUser();
        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)($current['id'] ?? 0)));
        $canManage = (bool)array_intersect($roles, ['administrator','pastor','secretary']);
        $sort = strtolower((string)$this->request->query('sort', 'date'));
        $direction = strtolower((string)$this->request->query('dir', 'desc'));
        $allowedSorts = ['date','title','author'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'date';
        }
        $direction = $direction === 'asc' ? 'asc' : 'desc';
        $articles = $this->news->list(30, !$canManage, $sort, $direction);
        $defaultImage = (string)$this->app->settings()->get('news_default_image', '/assets/img/news-default.png');
        $this->view('pastor/news/index', [
            'articles' => $articles,
            'defaultImage' => $defaultImage,
            'canManage' => $canManage,
            'sort' => $sort,
            'dir' => $direction,
        ], [
            'title' => 'News',
        ]);
    }

    public function show(string $slug): void
    {
        $this->requireAuth();
        $article = $this->news->findBySlug($slug);
        $current = $this->app->auth()->currentUser();
        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)($current['id'] ?? 0)));
        $canManage = (bool)array_intersect($roles, ['administrator','pastor','secretary']);
        if (!$article) {
            $this->abort(404);
        }
        $isPublished = (int)($article['is_published'] ?? 0) === 1;
        if (!$isPublished && !$canManage) {
            $this->abort(404);
        }
        $defaultImage = (string)$this->app->settings()->get('news_default_image', '/assets/img/news-default.png');
        $this->view('pastor/news/show', [
            'article' => $article,
            'defaultImage' => $defaultImage,
            'canManage' => $canManage,
        ], [
            'title' => $article['title'] ?? 'News',
        ]);
    }

    public function create(): void
    {
        $this->requireEditor();
        if ($this->request->isPost()) {
            $this->validateCsrfToken();
            $data = $this->validateArticleInput();
            if (isset($data['error'])) {
                $this->renderForm($data['error'], '', $data['input']);
                return;
            }
            $id = $this->news->store($data['input']);
            $article = $this->news->findBySlug($data['input']['slug']);
            $this->redirect('/pastor/news/' . ($article['slug'] ?? $id));
            return;
        }
        $this->renderForm();
    }

    public function edit(int $id): void
    {
        $this->requireEditor();
        $article = $this->findArticle($id);
        if ($this->request->isPost()) {
            $this->validateCsrfToken();
            $data = $this->validateArticleInput($id, $article);
            if (isset($data['error'])) {
                $this->renderForm($data['error'], '', $data['input'] + ['id' => $id]);
                return;
            }
            $this->news->update($id, $data['input']);
            $article = $this->news->findBySlug($data['input']['slug']);
            $this->redirect('/pastor/news/' . ($article['slug'] ?? $id));
            return;
        }
        $this->renderForm('', '', $article + ['id' => $id]);
    }

    public function delete(int $id): void
    {
        $this->requireEditor();
        $article = $this->findArticle($id);
        if (!$this->request->isPost()) {
            $this->abort(405);
        }
        $this->validateCsrfToken();
        $stmt = $this->app->pdo()->prepare("DELETE FROM news_articles WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $id]);
        $this->redirect('/pastor/news');
    }

    public function publish(int $id): void
    {
        $this->togglePublished($id, true);
    }

    public function unpublish(int $id): void
    {
        $this->togglePublished($id, false);
    }

    private function renderForm(string $error = '', string $success = '', array $input = []): void
    {
        $options = $this->authorOptions();
        $defaultImage = (string)$this->app->settings()->get('news_default_image', '/assets/img/news-default.png');
        if (!isset($input['is_published'])) {
            $input['is_published'] = 0;
        }
        $this->view('pastor/news/form', [
            'error' => $error,
            'success' => $success,
            'input' => $input,
            'pastors' => $options,
            'defaultImage' => $defaultImage,
        ], [
            'title' => !empty($input['id']) ? 'Edit News' : 'Add News',
        ]);
    }

    private function validateArticleInput(?int $id = null, array $existing = []): array
    {
        $title = trim((string)$this->request->input('title', ''));
        $body = HtmlSanitizer::clean(trim((string)$this->request->input('body', '')));
        $excerpt = trim((string)$this->request->input('excerpt', ''));
        $authorId = (int)$this->request->input('author_id', 0);
        $isPublished = (int)$this->request->input('is_published', (int)($existing['is_published'] ?? 0)) === 1;
        $current = $this->app->auth()->currentUser();
        if ($title === '' || $body === '' || $authorId < 1) {
            return ['error' => 'Title, content, and author are required.', 'input' => [
                'title' => $title,
                'body' => $body,
                'excerpt' => $excerpt,
                'author_id' => $authorId,
                'is_published' => $isPublished ? 1 : 0,
            ]];
        }
        $slug = $this->slugify($title);
        $imagePath = $this->handleUpload();
        if ($imagePath === null) {
            $imagePath = $this->request->input('existing_image', null);
        }
        $publishedAt = $isPublished
            ? ($existing['published_at'] ?? date('Y-m-d H:i:s'))
            : null;
        return [
            'input' => [
                'title' => $title,
                'slug' => $slug . ($id ? '-' . $id : ''),
                'body' => $body,
                'excerpt' => $excerpt,
                'image_path' => $imagePath,
                'is_published' => $isPublished ? 1 : 0,
                'published_at' => $publishedAt,
                'author_id' => $authorId,
                'created_by' => (int)($current['id'] ?? 0),
                'updated_by' => (int)($current['id'] ?? 0),
            ]
        ];
    }

    private function handleUpload(): ?string
    {
        $file = $this->request->file('image');
        if (!$file || (($file['error'] ?? \UPLOAD_ERR_NO_FILE) === \UPLOAD_ERR_NO_FILE)) {
            return null;
        }
        if (($file['error'] ?? \UPLOAD_ERR_OK) !== \UPLOAD_ERR_OK) {
            return null;
        }
        $tmp = $file['tmp_name'] ?? '';
        if (!is_file($tmp)) {
            return null;
        }
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg','jpeg','png','gif','webp'], true)) {
            return null;
        }
        $mime = @mime_content_type($tmp);
        $allowedMime = ['image/jpeg','image/png','image/gif','image/webp'];
        if ($mime && !in_array($mime, $allowedMime, true) && str_starts_with($mime, 'image/') === false) {
            return null;
        }
        if (@getimagesize($tmp) === false) {
            return null;
        }
        $targetDir = \function_exists('public_path') ? \public_path('uploads/news') : (base_path('public') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news');
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return null;
        }
        $name = uniqid('news_', true) . '.' . $ext;
        $target = $targetDir . DIRECTORY_SEPARATOR . $name;
        $moved = @move_uploaded_file($tmp, $target);
        if (!$moved && is_file($tmp)) {
            $moved = @rename($tmp, $target);
            if (!$moved) {
                $moved = @copy($tmp, $target);
                if ($moved) {
                    @unlink($tmp);
                }
            }
        }
        if ($moved) {
            return '/uploads/news/' . $name;
        }
        return null;
    }

    private function slugify(string $value): string
    {
        $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $value), '-'));
        return $slug ?: uniqid('news');
    }

    private function findArticle(int $id): array
    {
        $row = $this->news->find($id);
        if (!$row) {
            $this->abort(404);
        }
        return $row;
    }

    private function requireAuth(): void
    {
        if (!$this->app->auth()->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }
    }

    private function requireEditor(): void
    {
        $this->requireAuth();
        $user = $this->app->auth()->currentUser();
        $roles = array_map('strtolower', $this->app->auth()->getUserRoles((int)($user['id'] ?? 0)));
        if (!array_intersect($roles, ['administrator','pastor','secretary'])) {
            $this->abort(403, 'You do not have permission to manage news.');
        }
    }

    private function authorOptions(): array
    {
        $options = $this->pastors->pastors();
        $current = $this->app->auth()->currentUser();
        if ($current) {
            $exists = false;
            foreach ($options as $opt) {
                if ((int)($opt['id'] ?? 0) === (int)$current['id']) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $options[] = [
                    'id' => $current['id'],
                    'username' => $current['username'] ?? 'Current User',
                    'email' => $current['email'] ?? '',
                ];
            }
        }
        return $options;
    }

    private function togglePublished(int $id, bool $published): void
    {
        $this->requireEditor();
        if (!$this->request->isPost()) {
            $this->abort(405);
        }
        $this->validateCsrfToken();
        $article = $this->findArticle($id);
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);
        $this->news->setPublished((int)$article['id'], $published, $userId);
        $this->redirect('/pastor/news/' . urlencode($article['slug']));
    }
}
