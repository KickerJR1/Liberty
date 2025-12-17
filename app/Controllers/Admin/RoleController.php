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
use Exception;
use PDO;

/**
 * Controller for RoleController.
 */
class RoleController extends BaseController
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
        $this->requirePermission('admin.role_manager');

        $error = '';
        $success = '';
        $warning = '';

        if ($this->request->isPost()) {
            $this->validateCsrfToken();
            try {
                if ($this->request->input('add_role') !== null) {
                    $this->addRole();
                    $success = 'Role added successfully and ACL updated.';
                } elseif (($roleId = $this->request->input('delete_role')) !== null) {
                    $this->deleteRole((int)$roleId);
                    $success = 'Role deleted and ACL updated.';
                } elseif ($this->request->input('rename_role') !== null) {
                    $this->renameRole();
                    $success = 'Role renamed and ACL updated.';
                } elseif ($this->request->input('save_role_colors') !== null) {
                    $renamed = $this->renameSubmittedRoles();
                    $result = $this->updateRoleColors();
                    $success = $result['success'] ?? '';
                    $warning = $result['warning'] ?? '';
                    if ($renamed > 0) {
                        $suffix = $success ? ' ' : '';
                        $success .= $suffix . "{$renamed} role name(s) updated.";
                    }
                }
            } catch (Exception $e) {
                $error = 'Error: ' . $e->getMessage();
            }
        }

        $roles = $this->pdo->query("SELECT * FROM roles ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

        $this->view('admin/roles/index', [
            'roles' => $roles,
            'error' => $error,
            'success' => $success,
            'warning' => $warning,
        ], [
            'title' => 'Role & Permission Manager',
        ]);
    }

    private function addRole(): void
    {
        $name = trim($this->request->input('role_name', ''));
        if ($name === '') {
            throw new Exception('Role name is required.');
        }

        $stmt = $this->pdo->prepare("INSERT INTO roles (name) VALUES (:n)");
        $stmt->execute([':n' => $name]);
        $this->syncAndLog("Created new role: {$name}");
    }

    private function deleteRole(int $roleId): void
    {
        $name = $this->lookupRoleName($roleId);
        $slug = strtolower((string)$name);
        if (in_array($slug, ['administrator', 'super-admin'], true)) {
            throw new Exception("The {$name} role cannot be deleted.");
        }

        $stmt = $this->pdo->prepare("DELETE FROM roles WHERE id = :id");
        $stmt->execute([':id' => $roleId]);
        $this->syncAndLog("Deleted role ID: {$roleId}");
    }

    private function lookupRoleName(int $roleId): string
    {
        $stmt = $this->pdo->prepare("SELECT name FROM roles WHERE id = :id");
        $stmt->execute([':id' => $roleId]);
        $name = $stmt->fetchColumn();
        if ($name === false) {
            throw new Exception('Role not found.');
        }
        return (string)$name;
    }

    private function renameRole(): void
    {
        $roleId = (int)$this->request->input('rename_role');
        $nameInput = $this->request->input('new_name', '');
        if (is_array($nameInput)) {
            $newName = trim((string)($nameInput[$roleId] ?? ''));
        } else {
            $newName = trim((string)$nameInput);
        }
        $currentName = $this->lookupRoleName($roleId);
        $slug = strtolower($currentName);
        if (in_array($slug, ['administrator', 'super-admin'], true)) {
            throw new Exception("The {$currentName} role cannot be renamed.");
        }
        if ($newName === '') {
            throw new Exception('A new role name is required.');
        }
        $stmt = $this->pdo->prepare("UPDATE roles SET name = :n WHERE id = :id");
        $stmt->execute([':n' => $newName, ':id' => $roleId]);
        $this->syncAndLog("Renamed role ID {$roleId} to {$newName}");
    }

    private function renameSubmittedRoles(): int
    {
        $names = $this->request->input('new_name', []);
        if (!is_array($names) || empty($names)) {
            return 0;
        }

        $stmt = $this->pdo->prepare("UPDATE roles SET name = :n WHERE id = :id");
        $count = 0;
        foreach ($names as $roleId => $newName) {
            $roleId = (int)$roleId;
            $clean = trim((string)$newName);
            if ($roleId <= 0 || $clean === '') {
                continue;
            }
            $currentName = $this->lookupRoleName($roleId);
            $slug = strtolower($currentName);
            if (in_array($slug, ['administrator', 'super-admin'], true)) {
                continue;
            }
            $stmt->execute([':n' => $clean, ':id' => $roleId]);
            $count++;
        }

        if ($count > 0) {
            $this->syncAndLog("Renamed {$count} role(s) via bulk save.");
        }

        return $count;
    }

    private function updateRoleColors(): array
    {
        $payload = $this->request->input('role_colors', []);
        if (!is_array($payload) || empty($payload)) {
            return ['error' => 'No color selections were provided.'];
        }

        $stmt = $this->pdo->query("SELECT id, name FROM roles");
        $roles = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        if (!$roles) {
            return ['error' => 'No roles exist to update.'];
        }

        $updates = [];
        foreach ($payload as $roleId => $colors) {
            $roleId = (int)$roleId;
            if (!isset($roles[$roleId])) {
                continue;
            }
            $bg = strtoupper(trim((string)($colors['bg'] ?? '')));
            $text = strtoupper(trim((string)($colors['text'] ?? '')));
            if (!$this->isValidHex($bg) || !$this->isValidHex($text)) {
                return ['error' => "Invalid HEX color supplied for {$roles[$roleId]}."];
            }
            $updates[$roleId] = [
                'name' => $roles[$roleId],
                'bg' => $bg,
                'text' => $text,
            ];
        }

        if (empty($updates)) {
            return ['error' => 'No valid role colors submitted.'];
        }

        $bgValues = array_map(fn($row) => $row['bg'], $updates);
        $duplicates = array_diff_assoc($bgValues, array_unique($bgValues));
        if (!empty($duplicates)) {
            return ['error' => 'Each role must use a unique background color.'];
        }

        $warningMessages = $this->proximityWarnings($updates);

        $updateStmt = $this->pdo->prepare("
            UPDATE roles
               SET badge_bg_color = :bg,
                   badge_text_color = :text
             WHERE id = :id
        ");
        foreach ($updates as $roleId => $row) {
            $updateStmt->execute([
                ':bg' => $row['bg'],
                ':text' => $row['text'],
                ':id' => $roleId,
            ]);
        }

        $this->syncAndLog('Updated role color assignments.');

        return [
            'success' => 'Role colors saved successfully.',
            'warning' => implode(' ', $warningMessages),
        ];
    }

    private function syncAndLog(string $message): void
    {
        $this->logger->log($this->app->auth()->currentUser()['username'] ?? 'system', $message);
        $this->sync->sync();
    }

    private function isValidHex(string $value): bool
    {
        return (bool)preg_match('/^#[0-9A-F]{6}$/i', $value);
    }

    private function proximityWarnings(array $updates): array
    {
        $warnings = [];
        $entries = array_values($updates);
        $count = count($entries);
        for ($i = 0; $i < $count; $i++) {
            for ($j = $i + 1; $j < $count; $j++) {
                $distance = $this->colorDistance($entries[$i]['bg'], $entries[$j]['bg']);
                if ($distance < 45) {
                    $warnings[] = sprintf(
                        'Background colors for %s and %s are visually similar.',
                        $entries[$i]['name'],
                        $entries[$j]['name']
                    );
                }
            }
        }

        return array_unique($warnings);
    }

    private function colorDistance(string $hexA, string $hexB): float
    {
        $rgbA = $this->hexToRgb($hexA);
        $rgbB = $this->hexToRgb($hexB);
        return sqrt(
            ($rgbA[0] - $rgbB[0]) ** 2 +
            ($rgbA[1] - $rgbB[1]) ** 2 +
            ($rgbA[2] - $rgbB[2]) ** 2
        );
    }

    private function hexToRgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }
}
