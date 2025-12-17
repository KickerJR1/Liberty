<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for View.
 */
namespace App\Core;

use RuntimeException;

class View
{
    public static function render(string $view, array $data = [], array $layoutData = []): void
    {
        $viewFile = self::resolveViewPath($view);
        $content = self::capture($viewFile, $data);

        $layout = $layoutData['layout'] ?? 'layouts/main';
        unset($layoutData['layout']);
        $layoutFile = self::resolveViewPath($layout);

        $variables = array_merge($layoutData, [
            'content' => $content,
        ]);

        extract($variables);
        require $layoutFile;
    }

    private static function resolveViewPath(string $view): string
    {
        $normalized = str_replace('.', DIRECTORY_SEPARATOR, $view);
        $path = view_path($normalized . '.php');

        if (!file_exists($path)) {
            throw new RuntimeException("View not found: {$view}");
        }

        return $path;
    }

    private static function capture(string $path, array $data): string
    {
        extract($data);
        ob_start();
        require $path;
        return (string)ob_get_clean();
    }
}
