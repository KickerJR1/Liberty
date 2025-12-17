<?php
/**
 * Fresh Menu Manager controller.
 *
 * PHP version 8
 */
namespace App\Controllers\Admin;

use App\Core\App;
use App\Services\AclSync;
use App\Support\AccessLevel;
use PDO;
use PDOException;

class MenuController extends BaseController
{
    private PDO $pdo;
    private AclSync $aclSync;
    /** @var array<string,bool> */
    private array $menuColumns;

    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->aclSync = new AclSync($this->pdo);
        $this->menuColumns = $this->discoverMenuColumns();
    }

    /**
     * Render the new Menu Manager UI.
     */
    public function index(): void
    {
        $this->requirePermission('admin/change_menu', AccessLevel::READ);

        $parents = $this->parentOptions();
        $roles = $this->loadRoles();
        $menus = $this->fetchMenus(null, $roles);

        $this->view('admin/menu/change', [
            'parentOptions' => $parents,
            'roles' => $roles,
            'menus' => $menus,
            'csrfToken' => $this->csrfToken(),
        ], [
            'title' => 'Menu Manager',
        ]);
    }

    /**
     * AJAX: list menus filtered by parent (or all).
     */
    public function list(): void
    {
        $this->requirePermission('admin/change_menu', AccessLevel::READ);
        $parentRaw = $this->request->query('parent_id', 'all');
        $parentId = (is_string($parentRaw) && strtolower($parentRaw) === 'all') ? null : (int)$parentRaw;

        $menus = $this->fetchMenus($parentId, $this->loadRoles());
        $this->json(['items' => $menus]);
    }

    /**
     * Create a new menu item.
     */
    public function store(): void
    {
        $this->requirePermission('admin/change_menu', AccessLevel::MODIFY);
        $this->validateCsrfToken();

        $payload = $this->validatedPayload();
        try {
            $this->pdo->beginTransaction();
            $menuId = $this->createMenu($payload);
            $this->persistRoles($menuId, $payload['roles']);
            $this->pdo->commit();
            $this->aclSync->sync();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            $this->json(['success' => false, 'message' => 'Unable to create menu item.'], 500);
            return;
        }

        $item = $this->fetchSingle($menuId);
        $this->json(['success' => true, 'item' => $item]);
    }

    /**
     * Update an existing menu item.
     */
    public function update(int $id): void
    {
        $this->requirePermission('admin/change_menu', AccessLevel::MODIFY);
        $this->validateCsrfToken();

        if (!$this->menuExists($id)) {
            $this->json(['success' => false, 'message' => 'Menu item not found.'], 404);
            return;
        }

        $payload = $this->validatedPayload($id);
        try {
            $this->pdo->beginTransaction();
            $this->updateMenu($id, $payload);
            $this->persistRoles($id, $payload['roles']);
            $this->pdo->commit();
            $this->aclSync->sync();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            $this->json(['success' => false, 'message' => 'Unable to update menu item.'], 500);
            return;
        }

        $item = $this->fetchSingle($id);
        $this->json(['success' => true, 'item' => $item]);
    }

    /**
     * Delete a menu item and detach its roles.
     */
    public function destroy(int $id): void
    {
        $this->requirePermission('admin/change_menu', AccessLevel::DELETE);
        $this->validateCsrfToken();

        if (!$this->menuExists($id)) {
            $this->json(['success' => false, 'message' => 'Menu item not found.'], 404);
            return;
        }

        try {
            $this->pdo->beginTransaction();
            $this->pdo->prepare("UPDATE menu SET parent_id = NULL WHERE parent_id = :id")->execute(['id' => $id]);
            $this->pdo->prepare("DELETE FROM menu_roles WHERE menu_id = :id")->execute(['id' => $id]);
            $this->pdo->prepare("DELETE FROM menu WHERE id = :id")->execute(['id' => $id]);
            $this->pdo->commit();
            $this->aclSync->sync();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            $this->json(['success' => false, 'message' => 'Unable to delete menu item.'], 500);
            return;
        }

        $this->json(['success' => true]);
    }

    /**
     * Persist drag-and-drop order updates.
     */
    public function reorder(): void
    {
        $this->requirePermission('admin/change_menu', AccessLevel::MODIFY);
        $this->validateCsrfToken();

        $payload = json_decode($this->request->rawBody(), true);
        $items = $payload['items'] ?? null;
        if (!is_array($items)) {
            $this->json(['success' => false, 'message' => 'Invalid payload.'], 400);
            return;
        }

        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare("UPDATE menu SET parent_id = :parent_id, sort_order = :sort_order WHERE id = :id");
            foreach ($items as $item) {
                if (!isset($item['id'], $item['sort_order'])) {
                    continue;
                }
                $parentId = $item['parent_id'] ?? null;
                $stmt->execute([
                    'id' => (int)$item['id'],
                    'parent_id' => $parentId !== null ? (int)$parentId : null,
                    'sort_order' => (int)$item['sort_order'],
                ]);
            }
            $this->pdo->commit();
            $this->aclSync->sync();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            $this->json(['success' => false, 'message' => 'Unable to reorder menu items.'], 500);
            return;
        }

        $this->json(['success' => true]);
    }

    /**
     * Manual ACL sync endpoint.
     */
    public function syncAcl(): void
    {
        $this->requirePermission('admin/change_menu', AccessLevel::MODIFY);
        $this->validateCsrfToken();
        $this->aclSync->sync();
        $this->json(['success' => true]);
    }

    // ---- Data helpers -----------------------------------------------------

    private function parentOptions(): array
    {
        $sql = "
            SELECT id, title
            FROM menu
            WHERE parent_id IS NULL
              AND title <> 'Home'
              AND (link IS NULL OR TRIM(link) = '' OR TRIM(link) = '#')
            ORDER BY sort_order, id
        ";
        return $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function loadRoles(): array
    {
        return $this->pdo->query("SELECT id, name FROM roles ORDER BY name")->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function fetchMenus(?int $parentId, array $roles): array
    {
        $roleLookup = $this->roleLookup($roles);

        $stmt = $this->pdo->prepare("
            SELECT m.id,
                   m.title,
                   m.link,
                   m.parent_id,
                   m.sort_order,
                   m.visible,
                   m.created_by,
                   m.created_at,
                   m.updated_by,
                   m.updated_at,
                   parent.title AS parent_title,
                   GROUP_CONCAT(DISTINCT CONCAT(mr.role_id, ':', COALESCE(mr.access_level, 0)) SEPARATOR ',') AS role_levels
            FROM menu m
            LEFT JOIN menu parent ON parent.id = m.parent_id
            LEFT JOIN menu_roles mr ON mr.menu_id = m.id
            WHERE (:pid IS NULL) OR (m.id = :pid OR m.parent_id = :pid)
            GROUP BY m.id
            ORDER BY 
                CASE WHEN :pid IS NOT NULL AND m.id = :pid THEN 0 ELSE 1 END,
                m.parent_id,
                m.sort_order,
                m.id
        ");
        $stmt->execute(['pid' => $parentId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn($row) => $this->transformMenuRow($row, $roleLookup), $rows);
    }

    private function fetchSingle(int $id): ?array
    {
        $roleLookup = $this->roleLookup($this->loadRoles());
        $stmt = $this->pdo->prepare("
            SELECT m.id,
                   m.title,
                   m.link,
                   m.parent_id,
                   m.sort_order,
                   m.visible,
                   m.created_by,
                   m.created_at,
                   m.updated_by,
                   m.updated_at,
                   parent.title AS parent_title,
                   GROUP_CONCAT(DISTINCT CONCAT(mr.role_id, ':', COALESCE(mr.access_level, 0)) SEPARATOR ',') AS role_levels
            FROM menu m
            LEFT JOIN menu parent ON parent.id = m.parent_id
            LEFT JOIN menu_roles mr ON mr.menu_id = m.id
            WHERE m.id = :id
            GROUP BY m.id
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        return $this->transformMenuRow($row, $roleLookup);
    }

    private function transformMenuRow(array $row, array $roleLookup): array
    {
        $roleMap = $this->parseRoleLevels($row['role_levels'] ?? '', $roleLookup);
        return [
            'id' => (int)$row['id'],
            'title' => (string)$row['title'],
            'link' => (string)($row['link'] ?? ''),
            'parent_id' => $row['parent_id'] !== null ? (int)$row['parent_id'] : null,
            'parent_title' => $row['parent_title'] ?? null,
            'sort_order' => (int)$row['sort_order'],
            'visible' => (bool)$row['visible'],
            'roles' => $roleMap,
            'created_by' => $row['created_by'] ?? null,
            'created_at' => $row['created_at'] ?? null,
            'updated_by' => $row['updated_by'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    /**
     * @param string $encoded e.g. "3:2,4:5"
     * @return array<int,array<string,mixed>>
     */
    private function parseRoleLevels(string $encoded, array $roleLookup): array
    {
        if ($encoded === '') {
            return [];
        }
        $map = [];
        $parts = array_filter(array_map('trim', explode(',', $encoded)));
        foreach ($parts as $part) {
            [$roleId, $level] = array_pad(explode(':', $part, 2), 2, '');
            $rid = (int)$roleId;
            if ($rid <= 0) {
                continue;
            }
            $map[] = [
                'id' => $rid,
                'name' => $roleLookup[$rid] ?? 'Role ' . $rid,
                'access' => AccessLevel::normalize((int)$level),
            ];
        }
        return $map;
    }

    private function validatedPayload(?int $updatingId = null): array
    {
        $title = trim((string)$this->request->input('title', ''));
        $link = trim((string)$this->request->input('link', ''));
        $parentRaw = $this->request->input('parent_id', null);
        $visibleRaw = strtolower((string)$this->request->input('visible', 'yes'));
        $sortOrder = (int)$this->request->input('sort_order', 0);
        $rolesRaw = $this->request->input('roles', []);

        if ($title === '' || $link === '') {
            $this->json(['success' => false, 'message' => 'Title and link are required.'], 422);
            exit;
        }

        $parentId = ($parentRaw === '' || $parentRaw === null) ? null : (int)$parentRaw;
        if ($updatingId !== null && $parentId === $updatingId) {
            $this->json(['success' => false, 'message' => 'A menu item cannot be its own parent.'], 422);
            exit;
        }
        if ($parentId !== null && !$this->menuExists($parentId)) {
            $this->json(['success' => false, 'message' => 'Selected parent does not exist.'], 422);
            exit;
        }

        return [
            'title' => $title,
            'link' => $link,
            'parent_id' => $parentId,
            'visible' => $visibleRaw === 'yes' ? 1 : 0,
            'sort_order' => $sortOrder,
            'roles' => $this->buildRoleMasks($rolesRaw),
        ];
    }

    private function buildRoleMasks($raw): array
    {
        $result = [];
        if (!is_array($raw)) {
            return $result;
        }
        foreach ($raw as $roleId => $flags) {
            $rid = (int)$roleId;
            if ($rid <= 0) {
                continue;
            }
            $mask = $this->maskFromFlags($flags);
            $result[$rid] = AccessLevel::normalize($mask);
        }
        return $result;
    }

    private function maskFromFlags($flags): int
    {
        if (!is_array($flags)) {
            $val = (int)$flags;
            return AccessLevel::normalize($val);
        }
        if (in_array('none', $flags, true)) {
            return AccessLevel::NONE;
        }
        $mask = AccessLevel::NONE;
        foreach ($flags as $flag) {
            $flag = is_numeric($flag) ? (int)$flag : strtolower((string)$flag);
            $mask |= match ($flag) {
                'submit', AccessLevel::SUBMIT => AccessLevel::SUBMIT,
                'read', AccessLevel::READ => AccessLevel::READ,
                'modify', AccessLevel::MODIFY => AccessLevel::MODIFY,
                'delete', AccessLevel::DELETE => AccessLevel::DELETE,
                default => AccessLevel::NONE,
            };
        }
        return AccessLevel::normalize($mask);
    }

    private function createMenu(array $payload): int
    {
        $columns = ['title', 'link', 'parent_id', 'sort_order', 'visible'];
        $data = [
            'title' => $payload['title'],
            'link' => $payload['link'],
            'parent_id' => $payload['parent_id'],
            'sort_order' => $payload['sort_order'],
            'visible' => $payload['visible'],
        ];

        $now = date('Y-m-d H:i:s');
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);
        if ($this->supportsColumn('created_by')) {
            $columns[] = 'created_by';
            $data['created_by'] = $userId ?: null;
        }
        if ($this->supportsColumn('created_at')) {
            $columns[] = 'created_at';
            $data['created_at'] = $now;
        }
        if ($this->supportsColumn('updated_by')) {
            $columns[] = 'updated_by';
            $data['updated_by'] = $userId ?: null;
        }
        if ($this->supportsColumn('updated_at')) {
            $columns[] = 'updated_at';
            $data['updated_at'] = $now;
        }

        $placeholders = array_map(fn($c) => ':' . $c, $columns);
        $sql = "INSERT INTO menu (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $placeholders) . ")";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);

        return (int)$this->pdo->lastInsertId();
    }

    private function updateMenu(int $id, array $payload): void
    {
        $set = [
            'title = :title',
            'link = :link',
            'parent_id = :parent_id',
            'sort_order = :sort_order',
            'visible = :visible',
        ];
        $data = [
            'id' => $id,
            'title' => $payload['title'],
            'link' => $payload['link'],
            'parent_id' => $payload['parent_id'],
            'sort_order' => $payload['sort_order'],
            'visible' => $payload['visible'],
        ];

        $now = date('Y-m-d H:i:s');
        $userId = (int)($this->app->auth()->currentUser()['id'] ?? 0);
        if ($this->supportsColumn('updated_by')) {
            $set[] = 'updated_by = :updated_by';
            $data['updated_by'] = $userId ?: null;
        }
        if ($this->supportsColumn('updated_at')) {
            $set[] = 'updated_at = :updated_at';
            $data['updated_at'] = $now;
        }

        $sql = "UPDATE menu SET " . implode(', ', $set) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($data);
    }

    private function persistRoles(int $menuId, array $roles): void
    {
        $this->pdo->prepare("DELETE FROM menu_roles WHERE menu_id = :id")->execute(['id' => $menuId]);
        if (empty($roles)) {
            return;
        }

        $stmt = $this->pdo->prepare("INSERT INTO menu_roles (menu_id, role_id, access_level) VALUES (:mid, :rid, :lvl)");
        foreach ($roles as $roleId => $level) {
            $roleId = (int)$roleId;
            $level = AccessLevel::normalize((int)$level);
            if ($roleId > 0 && $level > AccessLevel::NONE) {
                $stmt->execute([
                    'mid' => $menuId,
                    'rid' => $roleId,
                    'lvl' => $level,
                ]);
            }
        }
    }

    private function menuExists(int $id): bool
    {
        $stmt = $this->pdo->prepare("SELECT 1 FROM menu WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetchColumn();
    }

    private function roleLookup(array $roles): array
    {
        $map = [];
        foreach ($roles as $role) {
            $map[(int)$role['id']] = $role['name'];
        }
        return $map;
    }

    private function discoverMenuColumns(): array
    {
        $map = [];
        try {
            $columns = $this->pdo->query("SHOW COLUMNS FROM menu")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($columns as $col) {
                $map[strtolower((string)$col)] = true;
            }
        } catch (PDOException $e) {
            $map = [];
        }
        return $map;
    }

    private function supportsColumn(string $column): bool
    {
        return isset($this->menuColumns[strtolower($column)]);
    }
}
