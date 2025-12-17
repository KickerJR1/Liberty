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

/**
 * Controller for UserPreferenceController.
 */
class UserPreferenceController extends Controller
{
    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
    }

    /**
     * Handle edit.
     * @return void
     */
    public function edit(): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        $user = $auth->currentUser();
        $userId = (int)$user['id'];

        $defaults = $this->defaultAppearance();
        $stored = $this->app->userPreferences()->get($userId, 'appearance', $defaults);
        if (!is_array($stored)) {
            $stored = $defaults;
        } else {
            $stored = array_merge($defaults, $stored);
        }

        $success = $error = null;

        if ($this->request->isPost()) {
            $this->validateCsrfToken();
            try {
                $payload = $this->validateAppearanceInput($defaults);
                $this->app->userPreferences()->set($userId, 'appearance', $payload);
                $stored = array_merge($defaults, $payload);
                $success = 'Your accessibility preferences were updated.';
            } catch (\Throwable $e) {
                $error = $e->getMessage();
            }
        }

        $this->view('profile/preferences', [
            'appearance' => $stored,
            'success' => $success,
            'error' => $error,
            'csrfToken' => $this->csrfToken(),
            'fontOptions' => $this->fontOptions(),
        ], [
            'title' => 'Accessibility & Personalization',
        ]);
    }

    private function validateAppearanceInput(array $defaults): array
    {
        $useCustomColors = !empty($this->request->input('custom_colors'));
        $background = $useCustomColors ? $this->sanitizeColor($this->request->input('background_color')) : null;
        $fontColor = $useCustomColors ? $this->sanitizeColor($this->request->input('font_color')) : null;
        $lineHeightInput = (float)$this->request->input('line_height', (float)$defaults['line_height'] * 10);
        $lineHeight = $lineHeightInput / 10;
        if ($lineHeight < 1.2 || $lineHeight > 2.5) {
            $lineHeight = (float)$defaults['line_height'];
        }
        $fontSize = (int)$this->request->input('font_size', (int)$defaults['font_size']);
        if ($fontSize < 14 || $fontSize > 26) {
            $fontSize = (int)$defaults['font_size'];
        }
        $fontFamily = (string)$this->request->input('font_family', $defaults['font_family']);
        if (!in_array($fontFamily, array_keys($this->fontOptions()), true)) {
            $fontFamily = $defaults['font_family'];
        }

        return [
            'background_color' => $background,
            'font_color' => $fontColor,
            'custom_colors' => $useCustomColors,
            'font_size' => $fontSize,
            'font_family' => $fontFamily,
            'line_height' => $lineHeight,
            'high_contrast' => !empty($this->request->input('high_contrast')),
            'highlight_links' => !empty($this->request->input('highlight_links')),
            'dyslexic_font' => !empty($this->request->input('dyslexic_font')),
            'reduce_motion' => !empty($this->request->input('reduce_motion')),
            'extra_spacing' => !empty($this->request->input('extra_spacing')),
            'show_focus_outline' => !empty($this->request->input('show_focus_outline')),
        ];
    }

    private function sanitizeColor(?string $value): ?string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $value)) {
            throw new \InvalidArgumentException('Color values must be 6-character hex codes.');
        }
        return strtoupper($value);
    }

    private function defaultAppearance(): array
    {
        return [
            'background_color' => null,
            'font_color' => null,
            'font_size' => 16,
            'font_family' => 'inherit',
            'line_height' => 1.5,
            'custom_colors' => false,
            'high_contrast' => false,
            'highlight_links' => false,
            'dyslexic_font' => false,
            'reduce_motion' => false,
            'extra_spacing' => false,
            'show_focus_outline' => false,
        ];
    }

    private function fontOptions(): array
    {
        return [
            'inherit' => 'Use Default',
            'Arial, sans-serif' => 'Arial',
            '"Helvetica Neue", Helvetica, Arial, sans-serif' => 'Helvetica Neue',
            '"Times New Roman", serif' => 'Times New Roman',
            'Georgia, serif' => 'Georgia',
            '"Trebuchet MS", sans-serif' => 'Trebuchet MS',
            '"Courier New", monospace' => 'Courier New',
            '"Comic Sans MS", cursive, sans-serif' => 'Comic Sans',
        ];
    }
}
