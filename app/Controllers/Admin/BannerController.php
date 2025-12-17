<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * PHP version 8
 *
 * @category Controller
 * @package  App\Controllers
 */
namespace App\Controllers\Admin;

use App\Core\App;
use Exception;
use PDO;

/**
 * Controller for BannerController.
 */
class BannerController extends BaseController
{
    private PDO $pdo;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $this->requirePermission('admin.upload_banner');

        $error = $success = null;
        $availableImages = $this->findExistingImages();
        $editId = (int)$this->request->query('edit', 0);

        if ($deleteId = (int)$this->request->query('delete', 0)) {
            $stmt = $this->pdo->prepare("DELETE FROM banners WHERE id = :id");
            $stmt->execute(['id' => $deleteId]);
            $success = 'Banner deleted successfully.';
        }

        if ($this->request->isPost()) {
            [$error, $success] = $this->handleSave();
        }

        $editData = null;
        if ($editId) {
            $stmt = $this->pdo->prepare("SELECT * FROM banners WHERE id = :id");
            $stmt->execute(['id' => $editId]);
            $editData = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $banners = $this->pdo
            ->query("SELECT * FROM banners ORDER BY id ASC")
            ->fetchAll(PDO::FETCH_ASSOC);

        $this->view('admin/banners', [
            'banners' => $banners,
            'editData' => $editData,
            'error' => $error,
            'success' => $success,
            'availableImages' => $availableImages,
        ], [
            'title' => 'Banner Manager',
        ]);
    }

    private function handleSave(): array
    {
        $error = null;
        $success = null;

        try {
            $pageKey = trim($this->request->input('page_key', ''));
            $title = trim($this->request->input('title', ''));
            $subtitle = trim($this->request->input('subtitle', ''));
            $id = (int)$this->request->input('id', 0);
            $existingImage = $this->sanitizeExistingImage($this->request->input('existing_image', ''));
            $filePath = $this->processUpload() ?? $existingImage;

            if ($id) {
                if ($filePath !== null) {
                    $stmt = $this->pdo->prepare("
                        UPDATE banners SET page_key=:page_key, title=:title, subtitle=:subtitle, image_path=:image_path
                        WHERE id=:id
                    ");
                    $stmt->execute([
                        'page_key' => $pageKey,
                        'title' => $title,
                        'subtitle' => $subtitle,
                        'image_path' => $filePath,
                        'id' => $id,
                    ]);
                } else {
                    $stmt = $this->pdo->prepare("
                        UPDATE banners SET page_key=:page_key, title=:title, subtitle=:subtitle
                        WHERE id=:id
                    ");
                    $stmt->execute([
                        'page_key' => $pageKey,
                        'title' => $title,
                        'subtitle' => $subtitle,
                        'id' => $id,
                    ]);
                }
                $success = 'Banner updated successfully.';
            } else {
                $stmt = $this->pdo->prepare("
                    INSERT INTO banners (page_key, title, subtitle, image_path)
                    VALUES (:page_key, :title, :subtitle, :image_path)
                    ON DUPLICATE KEY UPDATE
                        title = VALUES(title),
                        subtitle = VALUES(subtitle),
                        image_path = VALUES(image_path)
                ");
                $stmt->execute([
                    'page_key' => $pageKey,
                    'title' => $title,
                    'subtitle' => $subtitle,
                    'image_path' => $filePath ?: '/assets/images/banner/header-default.jpg',
                ]);
                $success = "Banner for '{$pageKey}' saved successfully.";
            }
        } catch (Exception $e) {
            $error = 'Error saving banner: ' . $e->getMessage();
        }

        return [$error, $success];
    }

    private function processUpload(): ?string
    {
        $file = $this->request->file('image');
        if (!$file || empty($file['name'])) {
            return null;
        }

        $uploadDir = base_path('public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'banner');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = basename($file['name']);
        $targetFile = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        $extension = strtolower(pathinfo($targetFile, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!in_array($extension, $allowed, true)) {
            throw new Exception('Only JPG, PNG, GIF, and WEBP files are allowed.');
        }

        if (!move_uploaded_file($file['tmp_name'], $targetFile)) {
            throw new Exception('Image upload failed.');
        }

        return '/assets/images/banner/' . $filename;
    }

    private function sanitizeExistingImage(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        // Prevent path traversal and only allow images that physically exist under /public.
        if (str_contains($value, '..')) {
            throw new Exception('Invalid image path.');
        }
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $extension = strtolower(pathinfo($value, PATHINFO_EXTENSION));
        if (!in_array($extension, $allowed, true)) {
            throw new Exception('Please select a valid image file.');
        }

        $normalized = '/' . ltrim($value, '/');
        if (strpos($normalized, '/assets/images/banner/') !== 0) {
            throw new Exception('Please select from the banner library.');
        }

        $fullPath = base_path('public' . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $normalized), DIRECTORY_SEPARATOR));
        if (!file_exists($fullPath)) {
            throw new Exception('Selected image does not exist on the server.');
        }

        return str_replace(DIRECTORY_SEPARATOR, '/', $normalized);
    }

    private function findExistingImages(): array
    {
        $roots = [
            base_path('public' . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'banner'),
        ];
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $found = [];

        foreach ($roots as $root) {
            if (!is_dir($root)) {
                continue;
            }
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
            );
            /** @var \SplFileInfo $file */
            foreach ($iterator as $file) {
                if (!$file->isFile()) {
                    continue;
                }
                $ext = strtolower($file->getExtension());
                if (!in_array($ext, $allowed, true)) {
                    continue;
                }
                $publicRoot = base_path('public');
                $relative = str_replace($publicRoot, '', $file->getPathname());
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
                $found[$relative] = true;
            }
        }

        ksort($found);
        return array_values(array_keys($found));
    }
}
