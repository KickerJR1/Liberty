<?php
/**
 * Register the new Menu Manager entry and align ACL.
 *
 * Run from project root: php scripts/register_change_menu.php
 */

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../app/Core/helpers.php';
require_once __DIR__ . '/../app/Core/Config.php';
require_once __DIR__ . '/../app/Core/Database.php';

use App\Core\Database;
use App\Services\AclSync;
use App\Support\AccessLevel;

$pdo = Database::connection();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function locateParentId(PDO $pdo): ?int
{
    $candidates = ['Administration', 'Admin', 'Dashboard'];
    foreach ($candidates as $title) {
        $stmt = $pdo->prepare("SELECT id FROM menu WHERE title = :title LIMIT 1");
        $stmt->execute(['title' => $title]);
        $id = $stmt->fetchColumn();
        if ($id !== false) {
            return (int)$id;
        }
    }
    return null;
}

$parentId = locateParentId($pdo);
$link = 'admin/change_menu';
$sortOrderStmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM menu WHERE parent_id " . ($parentId ? "= :pid" : "IS NULL"));
$sortOrderStmt->execute($parentId ? ['pid' => $parentId] : []);
$nextOrder = (int)$sortOrderStmt->fetchColumn();

$pdo->beginTransaction();
$existingStmt = $pdo->prepare("SELECT id FROM menu WHERE link = :link OR title = 'Menu Manager' LIMIT 1");
$existingStmt->execute(['link' => $link]);
$existingId = $existingStmt->fetchColumn();

if ($existingId) {
    $update = $pdo->prepare("UPDATE menu SET title = :title, link = :link, parent_id = :parent_id, visible = 1, sort_order = :sort_order WHERE id = :id");
    $update->execute([
        'title' => 'Menu Manager',
        'link' => $link,
        'parent_id' => $parentId,
        'sort_order' => $nextOrder,
        'id' => $existingId,
    ]);
    $menuId = (int)$existingId;
    echo "Updated existing menu entry #{$menuId}" . PHP_EOL;
} else {
    $insert = $pdo->prepare("INSERT INTO menu (title, link, parent_id, visible, sort_order) VALUES (:title, :link, :parent_id, 1, :sort_order)");
    $insert->execute([
        'title' => 'Menu Manager',
        'link' => $link,
        'parent_id' => $parentId,
        'sort_order' => $nextOrder,
    ]);
    $menuId = (int)$pdo->lastInsertId();
    echo "Inserted new menu entry #{$menuId}" . PHP_EOL;
}

$pdo->prepare("DELETE FROM menu_roles WHERE menu_id = :id")->execute(['id' => $menuId]);
$roles = $pdo->query("SELECT id, LOWER(name) AS slug FROM roles")->fetchAll(PDO::FETCH_ASSOC);
$roleStmt = $pdo->prepare("INSERT INTO menu_roles (menu_id, role_id, access_level) VALUES (:mid, :rid, :level)");
foreach ($roles as $role) {
    if (in_array($role['slug'], ['administrator', 'super-admin'], true)) {
        $roleStmt->execute([
            'mid' => $menuId,
            'rid' => (int)$role['id'],
            'level' => AccessLevel::DELETE,
        ]);
    }
}

$pdo->commit();

$sync = new AclSync($pdo);
$sync->syncMenu($menuId);

echo "ACL synced for {$link}" . PHP_EOL;
