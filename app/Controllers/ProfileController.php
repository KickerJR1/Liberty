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
use App\Services\AdminLogger;
use Exception;
use PDO;

/**
 * Controller for ProfileController.
 */
class ProfileController extends Controller
{
    private PDO $pdo;
    private AdminLogger $logger;

    /**
     * Handle __construct.
     * @param App $app
     * @return mixed
     */
    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->pdo = $app->pdo();
        $this->logger = new AdminLogger($this->pdo);
    }

    /**
     * Handle show.
     * @return void
     */
    public function show(): void
    {
        $auth = $this->app->auth();
        if (!$auth->isAuthenticated()) {
            $this->redirect('/login?redirect=' . urlencode($this->request->uri()));
        }

        $currentUser = $auth->currentUser();
        $currentUserId = (int)$currentUser['id'];
        $targetUserId = (int)$this->request->query('id', $currentUserId);
        $isAdmin = $auth->hasRole($currentUserId, 'Administrator');

        if (!$isAdmin && $targetUserId !== $currentUserId) {
            $this->abort(403, 'You cannot access another user\'s profile.');
        }

        $userData = $this->loadUser($targetUserId);
        if (!$userData) {
            $this->abort(404, 'User not found.');
        }

        [$error, $success, $userData] = $this->handlePost($userData, $currentUser, $targetUserId, $isAdmin);

        $this->view('profile/show', [
            'user' => $userData,
            'error' => $error,
            'success' => $success,
            'isAdmin' => $isAdmin,
            'isSelf' => $targetUserId === $currentUserId,
            'forcePasswordReset' => $this->app->auth()->mustResetPassword(),
            'memoryGroups' => $this->memoryGroups(),
            'userMemoryGroupId' => $this->userMemoryGroupId($targetUserId),
        ], [
            'title' => $targetUserId === $currentUserId ? 'My Profile' : 'User Profile',
        ]);
    }

    private function loadUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function handlePost(array $userData, array $currentUser, int $targetId, bool $isAdmin): array
    {
        $error = $success = null;

        if (!$this->request->isPost()) {
            return [$error, $success, $userData];
        }

        if ($this->request->input('update_profile') !== null) {
            try {
                $memoryGroupId = $this->request->input('memory_group_id');
                $stmt = $this->pdo->prepare("
                    UPDATE users SET
                        fName = :fName, lName = :lName, email = :email, phone = :phone,
                        address = :address, city = :city, state = :state, zip = :zip,
                        dob = :dob, parents = :parents, school = :school, interests = :interests
                    WHERE id = :id
                ");
                $stmt->execute([
                    'fName' => $this->request->input('fName'),
                    'lName' => $this->request->input('lName'),
                    'email' => $this->request->input('email'),
                    'phone' => $this->request->input('phone'),
                    'address' => $this->request->input('address'),
                    'city' => $this->request->input('city'),
                    'state' => $this->request->input('state'),
                    'zip' => $this->request->input('zip'),
                    'dob' => $this->request->input('dob'),
                    'parents' => $this->request->input('parents'),
                    'school' => $this->request->input('school'),
                    'interests' => $this->request->input('interests'),
                    'id' => $targetId,
                ]);

                if ($memoryGroupId !== null && $memoryGroupId !== '') {
                    $this->upsertMemoryGroup((int)$targetId, (int)$memoryGroupId);
                    $this->syncAgeGroupRoleByGroupId((int)$targetId, (int)$memoryGroupId);
                } else {
                    $this->clearMemoryGroup((int)$targetId);
                    $this->removeAgeGroupRoles((int)$targetId);
                }

                $success = 'Profile updated successfully.';
                $actor = $currentUser['username'] ?? 'system';
                $message = $isAdmin && $targetId !== (int)$currentUser['id']
                    ? "Updated user #{$targetId}'s profile."
                    : 'Updated their profile.';
                $this->logger->log($actor, $message);
            } catch (Exception $e) {
                $error = 'Error updating profile: ' . $e->getMessage();
            }
        }

        if ($this->request->input('reset_password') !== null) {
            $newPassword = $this->request->input('new_password');
            $confirm = $this->request->input('confirm_password');
            if ($newPassword && $newPassword === $confirm) {
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $this->pdo->prepare("UPDATE users SET password_hash = :p, force_password_reset = 0 WHERE id = :id");
                $stmt->execute(['p' => $hash, 'id' => $targetId]);

                $actor = $currentUser['username'] ?? 'system';
                $message = $isAdmin && $targetId !== (int)$currentUser['id']
                    ? "Reset password for user #{$targetId}."
                    : 'Reset their own password.';
                $this->logger->log($actor, $message);
                $success = 'Password updated successfully.';
                if ($targetId === (int)$currentUser['id']) {
                    $this->app->auth()->clearForcedPasswordReset();
                }
            } else {
                $error = 'Passwords do not match.';
            }
        }

        $userData = $this->loadUser($targetId) ?? $userData;
        return [$error, $success, $userData];
    }

    private function memoryGroups(): array
    {
        try {
            $stmt = $this->pdo->query("SELECT id, name FROM bible_memory_groups WHERE is_active = 1 ORDER BY name");
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function userMemoryGroupId(int $userId): ?int
    {
        try {
            $stmt = $this->pdo->prepare("SELECT group_id FROM user_memory_groups WHERE user_id = :uid LIMIT 1");
            $stmt->execute(['uid' => $userId]);
            $gid = $stmt->fetchColumn();
            return $gid ? (int)$gid : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function upsertMemoryGroup(int $userId, int $groupId): void
    {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO user_memory_groups (user_id, group_id)
                VALUES (:uid, :gid)
                ON DUPLICATE KEY UPDATE group_id = VALUES(group_id)
            ");
            $stmt->execute(['uid' => $userId, 'gid' => $groupId]);
        } catch (\Throwable $e) {
            // ignore failures to avoid blocking profile updates
        }
    }

    private function clearMemoryGroup(int $userId): void
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM user_memory_groups WHERE user_id = :uid");
            $stmt->execute(['uid' => $userId]);
        } catch (\Throwable $e) {
            // ignore cleanup failures
        }
    }

    private function syncAgeGroupRoleByGroupId(int $userId, int $groupId): void
    {
        $groupStmt = $this->pdo->prepare("SELECT name FROM bible_memory_groups WHERE id = :id LIMIT 1");
        $groupStmt->execute(['id' => $groupId]);
        $groupName = $groupStmt->fetchColumn();
        if (!$groupName) {
            return;
        }
        $this->assignExclusiveAgeRole($userId, (string)$groupName);
    }

    private function assignExclusiveAgeRole(int $userId, string $roleName): void
    {
        $roleName = trim($roleName);
        $allowed = ['Adult', 'Junior', 'Teen'];
        if (!in_array($roleName, $allowed, true)) {
            return;
        }

        $roleIds = $this->ageRoleIds();
        $keepId = $roleIds[strtolower($roleName)] ?? null;
        if (!$keepId) {
            return;
        }

        // Remove other age roles first
        $this->removeAgeGroupRoles($userId);

        $stmt = $this->pdo->prepare("
            INSERT INTO user_roles (user_id, role_id)
            VALUES (:uid, :rid)
            ON DUPLICATE KEY UPDATE role_id = role_id
        ");
        $stmt->execute(['uid' => $userId, 'rid' => $keepId]);
    }

    private function removeAgeGroupRoles(int $userId): void
    {
        $ids = array_values($this->ageRoleIds());
        if (empty($ids)) {
            return;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("DELETE FROM user_roles WHERE user_id = ? AND role_id IN ($in)");
        $stmt->execute(array_merge([$userId], $ids));
    }

    private function ageRoleIds(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        $stmt = $this->pdo->query("SELECT id, name FROM roles WHERE LOWER(name) IN ('adult','junior','teen')");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $map = [];
        foreach ($rows as $row) {
            $map[strtolower($row['name'])] = (int)$row['id'];
        }
        $cache = $map;
        return $cache;
    }
}
