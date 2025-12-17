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
 * Controller for HomeIntroController.
 */
class HomeIntroController extends BaseController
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
        $this->requirePermission('admin/home-intro', $required);

        $error = null;
        $success = null;
        $record = $this->fetchRecord();

        if ($this->request->isPost()) {
            $this->validateCsrfToken();
            try {
                $record = $this->saveRecord();
                $success = 'Home welcome block updated.';
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $this->setPageEditor([
            'mode' => 'admin',
            'returnRoute' => '/',
            'label' => 'Back to Site',
        ]);

        $this->view('admin/home_intro/index', [
            'record' => $record,
            'error' => $error,
            'success' => $success,
            'fontOptions' => $this->fontOptions(),
            'photoShapeOptions' => $this->photoShapeOptions(),
        ], [
            'title' => 'Home Welcome Block',
        ]);
    }

    private function saveRecord(): array
    {
        $body = trim((string)$this->request->input('body_text', ''));
        $leftCaption = trim((string)$this->request->input('left_caption', ''));
        $rightCaption = trim((string)$this->request->input('right_caption', ''));
        $sectionBg = $this->sanitizeColor((string)$this->request->input('section_bg_color', '#f8f9fa'), '#f8f9fa');
        $leftCaptionBg = $this->sanitizeColor((string)$this->request->input('left_caption_bg_color', '#000000'), '#000000');
        $leftCaptionText = $this->sanitizeColor((string)$this->request->input('left_caption_text_color', '#ffffff'), '#ffffff');
        $rightCaptionBg = $this->sanitizeColor((string)$this->request->input('right_caption_bg_color', '#000000'), '#000000');
        $rightCaptionText = $this->sanitizeColor((string)$this->request->input('right_caption_text_color', '#ffffff'), '#ffffff');

        $leftFont = $this->sanitizeFont((string)$this->request->input('left_caption_font', 'inherit'));
        $rightFont = $this->sanitizeFont((string)$this->request->input('right_caption_font', 'inherit'));
        $leftShape = $this->sanitizePhotoShape((string)$this->request->input('left_photo_shape', 'rounded'));
        $rightShape = $this->sanitizePhotoShape((string)$this->request->input('right_photo_shape', 'rounded'));

        if ($body === '') {
            throw new \RuntimeException('Please enter the center text.');
        }

        $current = $this->fetchRecord();
        $leftPath = $this->processUpload('left_image', 'welcome_left');
        $rightPath = $this->processUpload('right_image', 'welcome_right');

        if (!$leftPath) {
            $leftPath = $current['left_image_path'] ?? '/assets/images/banner/header-page4.jpg';
        }
        if (!$rightPath) {
            $rightPath = $current['right_image_path'] ?? '/assets/images/banner/header-home.jpg';
        }

        $stmt = $this->pdo->prepare("
            INSERT INTO home_intro_section (
                id, body_text, section_bg_color,
                left_image_path, left_photo_shape, left_caption, left_caption_bg_color, left_caption_text_color, left_caption_font,
                right_image_path, right_photo_shape, right_caption, right_caption_bg_color, right_caption_text_color, right_caption_font,
                updated_by
            )
            VALUES (
                1, :body, :section_bg_color,
                :left_img, :left_shape, :left_caption, :left_caption_bg, :left_caption_text, :left_caption_font,
                :right_img, :right_shape, :right_caption, :right_caption_bg, :right_caption_text, :right_caption_font,
                :updated_by
            )
            ON DUPLICATE KEY UPDATE
                body_text = VALUES(body_text),
                section_bg_color = VALUES(section_bg_color),
                left_image_path = VALUES(left_image_path),
                left_photo_shape = VALUES(left_photo_shape),
                left_caption = VALUES(left_caption),
                left_caption_bg_color = VALUES(left_caption_bg_color),
                left_caption_text_color = VALUES(left_caption_text_color),
                left_caption_font = VALUES(left_caption_font),
                right_image_path = VALUES(right_image_path),
                right_photo_shape = VALUES(right_photo_shape),
                right_caption = VALUES(right_caption),
                right_caption_bg_color = VALUES(right_caption_bg_color),
                right_caption_text_color = VALUES(right_caption_text_color),
                right_caption_font = VALUES(right_caption_font),
                updated_by = VALUES(updated_by)
        ");
        $stmt->execute([
            'body' => $body,
            'section_bg_color' => $sectionBg,
            'left_img' => $leftPath,
            'left_shape' => $leftShape,
            'left_caption' => $leftCaption ?: 'Dr. Keith Warren Ã‚Â· Pastor',
            'left_caption_bg' => $leftCaptionBg,
            'left_caption_text' => $leftCaptionText,
            'left_caption_font' => $leftFont,
            'right_img' => $rightPath,
            'right_shape' => $rightShape,
            'right_caption' => $rightCaption ?: 'Rev. Dusty Dillman Ã‚Â· Youth Pastor',
            'right_caption_bg' => $rightCaptionBg,
            'right_caption_text' => $rightCaptionText,
            'right_caption_font' => $rightFont,
            'updated_by' => $this->app->auth()->currentUser()['id'] ?? null,
        ]);

        return $this->fetchRecord();
    }

    private function fetchRecord(): array
    {
        $defaults = [
            'body_text' => '',
            'section_bg_color' => '#f8f9fa',
            'left_image_path' => '/assets/images/banner/header-page4.jpg',
            'left_photo_shape' => 'rounded',
            'left_caption' => 'Dr. Keith Warren Ã‚Â· Pastor',
            'left_caption_bg_color' => '#000000',
            'left_caption_text_color' => '#ffffff',
            'left_caption_font' => 'inherit',
            'right_image_path' => '/assets/images/banner/header-home.jpg',
            'right_photo_shape' => 'rounded',
            'right_caption' => 'Rev. Dusty Dillman Ã‚Â· Youth Pastor',
            'right_caption_bg_color' => '#000000',
            'right_caption_text_color' => '#ffffff',
            'right_caption_font' => 'inherit',
        ];

        $stmt = $this->pdo->query('SELECT * FROM home_intro_section WHERE id = 1 LIMIT 1');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return $defaults;
        }

        return array_merge($defaults, $row);
    }

    private function processUpload(string $field, string $prefix): ?string
    {
        $file = $this->request->file($field);
        if (!$file || empty($file['name'])) {
            return null;
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            throw new \RuntimeException('Only JPG, PNG, GIF, and WEBP files are allowed.');
        }

        $uploadDir = base_path('public/uploads/home/welcome');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = sprintf('%s_%s.%s', $prefix, uniqid(), $ext);
        $target = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new \RuntimeException('Unable to store the uploaded image.');
        }

        return '/uploads/home/welcome/' . $filename;
    }

    private function sanitizeColor(string $value, string $default): string
    {
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            return strtolower($value);
        }
        return $default;
    }

    private function sanitizeFont(string $value): string
    {
        $fonts = array_keys($this->fontOptions());
        if (in_array($value, $fonts, true)) {
            return $value;
        }
        return 'inherit';
    }

    private function sanitizePhotoShape(string $value): string
    {
        $shapes = array_keys($this->photoShapeOptions());
        if (in_array($value, $shapes, true)) {
            return $value;
        }
        return 'rounded';
    }

    private function fontOptions(): array
    {
        return [
            'inherit' => 'Site Default',
            '"Playfair Display", serif' => 'Playfair Display',
            '"Times New Roman", serif' => 'Times New Roman',
            'Georgia, serif' => 'Georgia',
            '"Arial", sans-serif' => 'Arial',
            '"Helvetica", sans-serif' => 'Helvetica',
            '"Trebuchet MS", sans-serif' => 'Trebuchet MS',
            '"Open Sans", sans-serif' => 'Open Sans',
        ];
    }

    private function photoShapeOptions(): array
    {
        return [
            'square' => 'Square',
            'rounded' => 'Rounded Corners',
            'circle' => 'Circle',
        ];
    }
}
