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
use App\Support\AccessLevel;
use PDO;

/**
 * Controller for HomeCarouselController.
 */
class HomeCarouselController extends BaseController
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
        $required = $this->request->isPost() ? AccessLevel::MODIFY : AccessLevel::READ;
        $this->requirePermission('admin/home-carousel', $required);

        $error = null;
        $success = null;
        $editId = (int)$this->request->query('edit', 0);
        $editing = null;

        if ($this->request->isPost()) {
            $this->validateCsrfToken();
            $action = $this->request->input('action', 'save');
            try {
                if ($action === 'delete') {
                    $this->deleteSlide((int)$this->request->input('id', 0));
                    $success = 'Slide removed.';
                } elseif ($action === 'reorder') {
                    $this->reorderSlides($this->request->input('sort_order', []));
                    $success = 'Slide order updated.';
                } else {
                    [$success, $editId] = $this->saveSlide();
                }
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        if ($editId) {
            $editing = $this->findSlide($editId);
        }

        $slides = $this->allSlides();

        $this->view('admin/home_carousel/index', [
            'slides' => $slides,
            'editing' => $editing,
            'error' => $error,
            'success' => $success,
        ], [
            'title' => 'Home Carousel',
        ]);
    }

    private function saveSlide(): array
    {
        $id = (int)$this->request->input('id', 0);
        $title = trim((string)$this->request->input('title', ''));
        $caption = trim((string)$this->request->input('caption', ''));
        $buttonLabel = trim((string)$this->request->input('button_label', ''));
        $buttonUrl = trim((string)$this->request->input('button_url', ''));
        $isActive = (int)$this->request->input('is_active', 1);
        if (!in_array($isActive, [0, 1, 2, 3], true)) {
            $isActive = 1;
        }
        $sortOrder = (int)$this->request->input('sort_order_single', 0);

        if ($sortOrder <= 0) {
            $sortOrder = (int)$this->pdo->query('SELECT IFNULL(MAX(sort_order), 0) + 1 FROM home_carousel_slides')->fetchColumn();
        }

        $imagePath = $this->processUpload('image');
        if ($id === 0 && !$imagePath) {
            $imagePath = '/assets/images/banner/header-home.jpg';
        }

        if ($id) {
            $existing = $this->findSlide($id);
            if (!$existing) {
                throw new \RuntimeException('Slide not found.');
            }
            if (!$imagePath) {
                $imagePath = $existing['image_path'];
            }

            $stmt = $this->pdo->prepare("
                UPDATE home_carousel_slides
                SET title=:title, caption=:caption, button_label=:button_label, button_url=:button_url,
                    image_path=:image_path, sort_order=:sort_order, is_active=:is_active
                WHERE id=:id
            ");
            $stmt->execute([
                'title' => $title,
                'caption' => $caption,
                'button_label' => $buttonLabel ?: null,
                'button_url' => $buttonUrl ?: null,
                'image_path' => $imagePath,
                'sort_order' => $sortOrder > 0 ? $sortOrder : $existing['sort_order'],
                'is_active' => $isActive,
                'id' => $id,
            ]);
            return ['Slide updated successfully.', $id];
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO home_carousel_slides
                (title, caption, button_label, button_url, image_path, sort_order, is_active)
            VALUES
                (:title, :caption, :button_label, :button_url, :image_path, :sort_order, :is_active)
        ");
        $stmt->execute([
            'title' => $title,
            'caption' => $caption,
            'button_label' => $buttonLabel ?: null,
            'button_url' => $buttonUrl ?: null,
            'image_path' => $imagePath,
            'sort_order' => $sortOrder > 0 ? $sortOrder : 1,
            'is_active' => $isActive,
        ]);

        return ['Slide added successfully.', 0];
    }

    private function deleteSlide(int $id): void
    {
        if ($id <= 0) {
            throw new \RuntimeException('Invalid slide.');
        }
        $stmt = $this->pdo->prepare('DELETE FROM home_carousel_slides WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    private function reorderSlides(array $sortOrders): void
    {
        if (empty($sortOrders) || !is_array($sortOrders)) {
            throw new \RuntimeException('No ordering data received.');
        }

        $stmt = $this->pdo->prepare('UPDATE home_carousel_slides SET sort_order = :sort WHERE id = :id');
        foreach ($sortOrders as $id => $order) {
            $id = (int)$id;
            $order = (int)$order;
            if ($id <= 0) {
                continue;
            }
            $stmt->execute([
                'sort' => max(1, $order),
                'id' => $id,
            ]);
        }
    }

    private function findSlide(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM home_carousel_slides WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $slide = $stmt->fetch(PDO::FETCH_ASSOC);
        return $slide ?: null;
    }

    private function allSlides(): array
    {
        return $this->pdo
            ->query('SELECT * FROM home_carousel_slides ORDER BY sort_order ASC, id ASC')
            ->fetchAll(PDO::FETCH_ASSOC);
    }

    private function processUpload(string $field): ?string
    {
        $file = $this->request->file($field);
        if (!$file || empty($file['name'])) {
            return null;
        }

        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $allowed, true)) {
            throw new \RuntimeException('Only JPG, PNG, GIF, and WEBP files are allowed.');
        }

        $uploadDir = base_path('public/uploads/home/carousel');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = uniqid('carousel_', true) . '.' . $extension;
        $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Unable to store the uploaded image.');
        }

        return '/uploads/home/carousel/' . $filename;
    }

}
