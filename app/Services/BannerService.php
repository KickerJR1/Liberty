<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for BannerService.
 */
namespace App\Services;

use PDO;

class BannerService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
        if (!isset($_SESSION['banner_cache'])) {
            $_SESSION['banner_cache'] = [];
        }
    }

    public function forPage(string $pageKey): array
    {
        $pageKey = $pageKey ?: 'home';
        // First, try an exact banner for the current page.
        if ($banner = $this->getBanner($pageKey)) {
            return $banner;
        }
        // If none exists, fall back to the designated "default" banner if present.
        if ($banner = $this->getBanner('default')) {
            return $banner;
        }

        return [
            'title' => 'Welcome to Our Site',
            'subtitle' => 'This page does not have a custom banner yet.',
            'image_path' => '/assets/images/default_banner.jpg',
        ];
    }

    private function getBanner(string $pageKey): ?array
    {
        $cache = $_SESSION['banner_cache'][$pageKey] ?? null;

        if ($cache && isset($cache['updated_at'])) {
            $stmt = $this->pdo->prepare("SELECT updated_at FROM banners WHERE page_key = :p LIMIT 1");
            $stmt->execute(['p' => $pageKey]);
            $dbUpdatedAt = $stmt->fetchColumn();

            if ($dbUpdatedAt && $dbUpdatedAt === ($cache['updated_at'] ?? null)) {
                return $cache;
            }
        }

        $stmt = $this->pdo->prepare("SELECT * FROM banners WHERE page_key = :p LIMIT 1");
        $stmt->execute(['p' => $pageKey]);
        $banner = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($banner) {
            $_SESSION['banner_cache'][$pageKey] = $banner;
        }

        return $banner;
    }
}
