<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for AclSync.
 */
namespace App\Services;

use PDO;
use PDOException;
use App\Support\AccessLevel;
use App\Support\ResourceNormalizer;

class AclSync
{
    private PDO $pdo;
    /** @var array<int,string> */
    private array $pastorSecretaryOnly = [
        'pastor/prayer-requests',
        'admin/pastor/calendar',
        'admin/pastor/office-hours',
    ];

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Synchronize ACL table with menu role assignments using multi-level access.
     * Administrator/Super-Admin receive enforced access (with Administrator
     * excluded from developer reset + admin log).
     */
    public function sync(bool $mergeOnly = false): void
    {
        $this->maybeEnsureUniqueIndex();
        if (!$mergeOnly) {
            $this->purgeAcl();
        }

        $roles = $this->loadRoles();
        $menus = $this->pdo->query("
            SELECT m.id,
                   m.link,
                   GROUP_CONCAT(CONCAT(mr.role_id, ':', COALESCE(mr.access_level, 0))) AS role_levels
            FROM menu m
            LEFT JOIN menu_roles mr ON mr.menu_id = m.id
            WHERE m.link IS NOT NULL AND TRIM(m.link) <> ''
            GROUP BY m.id
        ")->fetchAll(PDO::FETCH_ASSOC);

        $resources = array_values(array_unique(array_filter(array_map(function ($row) {
            return ResourceNormalizer::base((string)($row['link'] ?? ''));
        }, $menus))));

        foreach ($menus as $menu) {
            $this->syncMenuEntry($menu, $roles, $mergeOnly);
        }
    }

    public function syncMenu(int $menuId): void
    {
        $stmt = $this->pdo->prepare("
            SELECT m.id,
                   m.link,
                   GROUP_CONCAT(CONCAT(mr.role_id, ':', COALESCE(mr.access_level, 0))) AS role_levels
            FROM menu m
            LEFT JOIN menu_roles mr ON mr.menu_id = m.id
            WHERE m.id = :id
            GROUP BY m.id
        ");
        $stmt->execute(['id' => $menuId]);
        $menu = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$menu || empty($menu['link'])) {
            return;
        }

        $roles = $this->loadRoles();
        $this->syncMenuEntry($menu, $roles, false);
    }

    private function syncMenuEntry(array $menu, array $roles, bool $mergeOnly = false): void
    {
        $resource = ResourceNormalizer::base($menu['link'] ?? '');
        if ($resource === '') {
            return;
        }
        $assigned = $this->parseRoleLevels($menu['role_levels'] ?? null);

        foreach ($roles as $role) {
            $baseLevel = $assigned[$role['id']] ?? AccessLevel::NONE;
            if ($role['slug'] === 'super-admin') {
                $baseLevel = AccessLevel::DELETE;
            } elseif ($role['slug'] === 'administrator') {
                $baseLevel = $this->isRestrictedAdminResource($resource) ? AccessLevel::NONE : AccessLevel::DELETE;
            }

            if (
                $this->isPastorSecretaryOnlyResource($resource)
                && !in_array($role['slug'], ['super-admin', 'administrator', 'pastor', 'secretary'], true)
            ) {
                $baseLevel = AccessLevel::NONE;
            }
            $baseLevel = AccessLevel::normalize($baseLevel);

            // In merge-only mode, only insert missing rows; keep existing settings unless admin needs elevate.
            if ($mergeOnly) {
                $existingStmt = $this->pdo->prepare("SELECT access_level FROM acl WHERE resource = :res AND role_id = :rid");
                $existingStmt->execute(['res' => $resource, 'rid' => $role['id']]);
                $current = $existingStmt->fetchColumn();
                if ($current === false) {
                    $insert = $this->pdo->prepare("INSERT INTO acl (resource, role_id, access_level) VALUES (:res, :rid, :access)");
                    $insert->execute([
                        'res' => $resource,
                        'rid' => $role['id'],
                        'access' => $baseLevel
                    ]);
                } elseif (in_array($role['slug'], ['administrator', 'super-admin'], true)) {
                    $update = $this->pdo->prepare("UPDATE acl SET access_level = :level WHERE resource = :res AND role_id = :rid");
                    $update->execute(['level' => $baseLevel, 'res' => $resource, 'rid' => $role['id']]);
                }
            } else {
                $stmt = $this->pdo->prepare("
                    INSERT INTO acl (resource, role_id, access_level)
                    VALUES (:res, :rid, :access)
                    ON DUPLICATE KEY UPDATE access_level = VALUES(access_level)
                ");
                $stmt->execute([
                    'res' => $resource,
                    'rid' => $role['id'],
                    'access' => $baseLevel
                ]);
            }
        }
    }

    private function loadRoles(): array
    {
        return $this->pdo->query("SELECT id, name, LOWER(name) AS slug FROM roles")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function purgeAcl(): void
    {
        $this->pdo->exec("DELETE FROM acl");
    }

    private function maybeEnsureUniqueIndex(): void
    {
        try {
            $existsStmt = $this->pdo->prepare("
                SELECT COUNT(*)
                FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                  AND table_name = 'acl'
                  AND index_name = 'acl_resource_role_unique'
            ");
            $existsStmt->execute();
            $exists = (int)$existsStmt->fetchColumn() > 0;
            if ($exists) {
                return;
            }
            $this->pdo->exec("ALTER TABLE acl ADD UNIQUE KEY acl_resource_role_unique (resource, role_id)");
        } catch (PDOException $e) {
            // If the index already exists or cannot be created, continue without failing sync.
        }
    }

    private function parseRoleLevels(?string $encoded): array
    {
        if (!$encoded) {
            return [];
        }
        $map = [];
        $parts = array_filter(array_map('trim', explode(',', $encoded)));
        foreach ($parts as $part) {
            [$roleId, $level] = array_pad(explode(':', $part, 2), 2, '');
            $roleId = (int)$roleId;
            if ($roleId > 0) {
                $map[$roleId] = AccessLevel::normalize((int)$level);
            }
        }
        return $map;
    }

    private function isRestrictedAdminResource(string $resource): bool
    {
        $normalized = ltrim(strtolower($resource), '/');
        return in_array($normalized, ['admin/developer_reset', 'admin/admin_log', 'admin/logs'], true);
    }

    private function isPastorSecretaryOnlyResource(string $normalized): bool
    {
        $normalized = ltrim(strtolower($normalized), '/');
        return in_array($normalized, $this->pastorSecretaryOnly, true);
    }
}
