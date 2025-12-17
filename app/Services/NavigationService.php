<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for NavigationService.
 */
namespace App\Services;

use App\Core\Auth;
use App\Services\SettingsService;
use App\Support\AccessLevel;
use App\Support\ResourceNormalizer;
use PDO;

class NavigationService
{
    private PDO $pdo;
    private Auth $auth;
    private SettingsService $settings;
    private bool $bibleEnabled;
    private bool $photoAlbumsEnabled;

    /** @var array<int,string> */
    private array $pastorSecretaryOnly = [
        'pastor/prayer-requests',
        'admin/pastor/calendar',
        'admin/pastor/office-hours',
    ];

    public function __construct(PDO $pdo, Auth $auth, SettingsService $settings)
    {
        $this->pdo = $pdo;
        $this->auth = $auth;
        $this->settings = $settings;
        $this->bibleEnabled = (bool)$settings->get('bible_enabled', true);
        $this->photoAlbumsEnabled = (bool)$settings->get('photo_albums_enabled', true);
    }

    public function menuTree(): array
    {
        $rows = $this->pdo
            ->query("
                SELECT m.*, mr.role_id, mr.access_level
                FROM menu m
                LEFT JOIN menu_roles mr ON mr.menu_id = m.id
                WHERE m.visible = 1
                ORDER BY m.parent_id, m.sort_order, m.id ASC
            ")
            ->fetchAll(PDO::FETCH_ASSOC);

        $items = [];
        foreach ($rows as $row) {
            $id = (int)$row['id'];
            if (!isset($items[$id])) {
                $row['children'] = [];
                $row['role_levels'] = [];
                $row['url'] = $this->resolveUrl($row['link'] ?? '');
                $items[$id] = $row;
            }
            if (!empty($row['role_id'])) {
                $items[$id]['role_levels'][(int)$row['role_id']] = (int)($row['access_level'] ?? 0);
            }
        }

        $user = $this->auth->currentUser();
        $roleRecords = $user ? $this->auth->getUserRoleRecords((int)$user['id']) : [];
        if (empty($roleRecords)) {
            $guestRole = $this->auth->guestRoleRecord();
            if ($guestRole) {
                $roleRecords = [$guestRole];
            }
        }
        if (empty($roleRecords)) {
            return [];
        }
        $roleSlugs = array_column($roleRecords, 'slug');
        $isSuperAdmin = in_array('super-admin', $roleSlugs, true);
        $isAdmin = in_array('administrator', $roleSlugs, true);
        $isPastor = in_array('pastor', $roleSlugs, true);
        $isSecretary = in_array('secretary', $roleSlugs, true);

        $filtered = array_filter($items, function (array $item) use ($isSuperAdmin, $isAdmin, $isPastor, $isSecretary) {
            $resource = trim($item['link'] ?? '');
            $normalizedResource = ResourceNormalizer::base($resource);

            if (
                !$this->bibleEnabled
                && ($this->isBibleItem($item) || $this->isBibleAnalyticsItem($item))
            ) {
                return false;
            }

            if (
                !$this->photoAlbumsEnabled
                && $this->isPhotoAlbumsItem($item)
            ) {
                return false;
            }

            if ($resource === '') {
                return true;
            }

            // Enforce pastor/secretary-only constraint before menu ACL.
            if ($this->isPastorSecretaryOnlyResource($normalizedResource) && !($isSuperAdmin || $isAdmin || $isPastor || $isSecretary)) {
                return false;
            }

            // Admin restriction for developer reset + admin log.
            if ($isAdmin && $this->isRestrictedAdminResource($normalizedResource)) {
                return false;
            }

            // Super-admin always allowed.
            if ($isSuperAdmin) {
                return true;
            }

            // Use ACL (synced from Menu Manager) for all other cases.
            return $this->auth->canAccess($normalizedResource, AccessLevel::READ);
        });

        $lookup = [];
        foreach ($filtered as $item) {
            $item['children'] = [];
            $lookup[$item['id']] = $item;
        }

        $tree = [];
        foreach ($lookup as $id => &$item) {
            $parentId = $item['parent_id'] ?? null;
            if ($parentId && isset($lookup[$parentId])) {
                $lookup[$parentId]['children'][] = &$item;
            } else {
                $tree[] = &$item;
            }
        }
        unset($item);

        return $this->pruneEmptyParents($tree);
    }

    private function resolveUrl(string $link): string
    {
        $link = trim($link);
        if ($link === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $link)) {
            return $link;
        }

        $normalized = preg_replace('/\.php$/', '', $link);
        if (!str_contains($normalized, '/') && str_contains($normalized, '.')) {
            $normalized = str_replace('.', '/', $normalized);
        }
        if (str_starts_with($normalized, '/')) {
            return $normalized;
        }

        if (str_starts_with($normalized, 'admin/') || str_starts_with($normalized, '/admin')) {
            return '/' . ltrim($normalized, '/');
        }

        return '/' . basename($normalized);
    }

    private function pruneEmptyParents(array $nodes): array
    {
        $result = [];
        foreach ($nodes as $node) {
            if (!empty($node['children'])) {
                $node['children'] = $this->pruneEmptyParents($node['children']);
            }

            $hasChildren = !empty($node['children']);
            $hasDirectLink = $this->hasDirectLink($node);

            if ($hasChildren || $hasDirectLink) {
                $result[] = $node;
            }
        }
        return $result;
    }

    private function isPhotoAlbumsItem(array $item): bool
    {
        $title = strtolower(trim($item['title'] ?? ''));
        if ($title === 'photo albums') {
            return true;
        }

        $link = strtolower(ltrim(trim($item['link'] ?? ''), '/'));
        return $link === 'photos';
    }

    private function isBibleItem(array $item): bool
    {
        $title = strtolower(trim($item['title'] ?? ''));
        if ($title === 'bible') {
            return true;
        }

        $link = strtolower(ltrim(trim($item['link'] ?? ''), '/'));
        return $link === 'bible';
    }

    private function isBibleAnalyticsItem(array $item): bool
    {
        $title = strtolower(trim($item['title'] ?? ''));
        if ($title === 'bible analytics') {
            return true;
        }

        $link = strtolower(ltrim(trim($item['link'] ?? ''), '/'));
        return $link === 'pastor/bible-analytics';
    }

    private function hasDirectLink(array $node): bool
    {
        $url = trim($node['url'] ?? '');
        if ($url === '' || $url === '#') {
            return false;
        }

        $original = trim($node['link'] ?? '');
        if ($original === '' || $original === '#') {
            return false;
        }

        return true;
    }

    private function isRestrictedAdminResource(string $resource): bool
    {
        $normalized = ltrim(strtolower($resource), '/');
        return in_array($normalized, ['admin/developer_reset', 'admin/admin_log', 'admin/logs'], true);
    }

    private function isPastorSecretaryOnlyResource(string $normalizedResource): bool
    {
        return in_array($normalizedResource, $this->pastorSecretaryOnly, true);
    }
}
