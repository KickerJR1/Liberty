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
use App\Services\AclSync;
use App\Support\AccessLevel;
use PDO;
use Throwable;

/**
 * Controller for AclController.
 */
class AclController extends BaseController
{
    private PDO $pdo;
    private AclSync $sync;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->sync = new AclSync($this->pdo);
    }

    /**
     * Handle index.
     * @return void
     */
    public function index(): void
    {
        $requiredLevel = $this->request->isPost() ? AccessLevel::MODIFY : AccessLevel::READ;
        $this->requirePermission('admin/acl', $requiredLevel);

        if ($this->request->query('export') === 'csv') {
            $this->exportCsv();
            return;
        }

        $error = '';
        $success = '';

        if ($this->request->isPost()) {
            $this->validateCsrfToken();
            try {
                if ($this->request->input('rebuild_acl')) {
                    $this->sync->sync();
                    $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Manually rebuilt ACL via ACL Manager');
                    $success = 'ACL successfully rebuilt.';
                } elseif ($this->request->input('save_acl')) {
                    $this->saveLevels();
                    $success = 'Access levels saved.';
                }
            } catch (Throwable $e) {
                $error = 'Error updating ACL: ' . $e->getMessage();
            }
        }

        $roles = $this->pdo->query("SELECT id, name, LOWER(name) AS slug FROM roles ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        $menus = $this->pdo->query("
            SELECT id, link
            FROM menu
            WHERE link IS NOT NULL AND TRIM(link) <> ''
            ORDER BY link
        ")->fetchAll(PDO::FETCH_ASSOC);
        $resources = array_column($menus, 'link');

        $acl = [];
        $stmt = $this->pdo->query("SELECT resource, role_id, access_level FROM acl");
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $acl[$row['resource']][$row['role_id']] = (int)$row['access_level'];
        }

        $this->view('admin/acl/index', [
            'roles' => $roles,
            'resources' => $resources,
            'acl' => $acl,
            'error' => $error,
            'success' => $success,
            'menus' => $menus,
        ], [
            'title' => 'ACL Manager',
        ]);
    }

    private function saveLevels(): void
    {
        $levels = $this->request->input('access_levels', []);
        if (!is_array($levels)) {
            throw new \InvalidArgumentException('Invalid access level submission.');
        }

        $roles = $this->pdo->query("SELECT id, LOWER(name) AS slug FROM roles")->fetchAll(PDO::FETCH_ASSOC);
        $roleMap = [];
        foreach ($roles as $role) {
            $roleMap[(int)$role['id']] = $role['slug'];
        }

        $menus = $this->pdo->query("
            SELECT id, link
            FROM menu
            WHERE link IS NOT NULL AND TRIM(link) <> ''
        ")->fetchAll(PDO::FETCH_ASSOC);
        $resourceToMenu = [];
        foreach ($menus as $menu) {
            $resourceToMenu[trim($menu['link'])] = (int)$menu['id'];
        }

        $this->pdo->beginTransaction();
        try {
            $upsert = $this->pdo->prepare("
                INSERT INTO acl (resource, role_id, access_level)
                VALUES (:res, :rid, :lvl)
                ON DUPLICATE KEY UPDATE access_level = VALUES(access_level)
            ");

            $menuRoleDelete = $this->pdo->prepare("DELETE FROM menu_roles WHERE menu_id = :mid");
            $menuRoleInsert = $this->pdo->prepare("INSERT INTO menu_roles (menu_id, role_id, access_level) VALUES (:mid, :rid, :lvl)");

            foreach ($levels as $resource => $roleLevels) {
                $resource = trim((string)$resource);
                if ($resource === '') {
                    continue;
                }
                $menuId = $resourceToMenu[$resource] ?? null;
                $menuAssignments = [];

                foreach ($roleMap as $roleId => $slug) {
                    $raw = $roleLevels[$roleId] ?? [0];
                    $value = $this->buildMask($raw);
                    if ($slug === 'super-admin') {
                        $value = AccessLevel::FULL;
                    } elseif ($slug === 'administrator') {
                        $value = $this->isRestrictedAdminResource($resource) ? AccessLevel::NONE : AccessLevel::FULL;
                    }

                    $upsert->execute([
                        'res' => $resource,
                        'rid' => $roleId,
                        'lvl' => $value,
                    ]);

                    if ($menuId && $value > AccessLevel::NONE) {
                        $menuAssignments[$roleId] = $value;
                    }
                }

                if ($menuId) {
                    $menuRoleDelete->execute(['mid' => $menuId]);
                    foreach ($menuAssignments as $rid => $lvl) {
                        $menuRoleInsert->execute([
                            'mid' => $menuId,
                            'rid' => $rid,
                            'lvl' => $lvl,
                        ]);
                    }
                }
            }

            $this->pdo->commit();
            $this->sync->sync(true);
            $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Updated ACL access levels');
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function exportCsv(): void
    {
        $roles = $this->pdo->query("SELECT id, name FROM roles ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
        $resources = $this->pdo->query("SELECT DISTINCT link FROM menu WHERE link IS NOT NULL AND TRIM(link) <> '' ORDER BY link")->fetchAll(PDO::FETCH_COLUMN);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="acl_export_' . date('Y-m-d_His') . '.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, array_merge(['Resource'], array_column($roles, 'name')));

        foreach ($resources as $res) {
            $row = [$res];
            foreach ($roles as $role) {
                $stmt = $this->pdo->prepare("SELECT access_level FROM acl WHERE resource=:r AND role_id=:rid");
                $stmt->execute(['r' => $res, 'rid' => $role['id']]);
                $level = (int)$stmt->fetchColumn();
                $row[] = AccessLevel::label($level);
            }
            fputcsv($out, $row);
        }

        fclose($out);
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', 'Exported ACL table to CSV');
        exit;
    }

    private function isRestrictedAdminResource(string $resource): bool
    {
        $normalized = ltrim(strtolower($resource), '/');
        return in_array($normalized, ['admin/developer_reset', 'admin/admin_log', 'admin/logs'], true);
    }

    private function buildMask($raw): int
    {
        if (is_array($raw)) {
            $values = array_map('intval', $raw);
            if (in_array(0, $values, true)) {
                return AccessLevel::NONE;
            }
            $mask = 0;
            foreach ($values as $val) {
                $mask |= (int)$val;
            }
            return AccessLevel::normalize($mask);
        }
        $val = (int)$raw;
        return $val <= 0 ? AccessLevel::NONE : AccessLevel::normalize($val);
    }
}
