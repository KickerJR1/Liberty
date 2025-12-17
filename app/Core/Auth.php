<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for Auth.
 */
namespace App\Core;

use App\Core\RedisClient;
use App\Services\SettingsService;
use App\Services\UserActivityLogger;
use App\Support\AccessLevel;
use App\Support\ResourceNormalizer;
use DateTimeImmutable;
use PDO;

class Auth
{
    public const LOGIN_INVALID = 'invalid';
    public const LOGIN_SUCCESS = 'success';
    public const LOGIN_2FA_VERIFY = 'two_factor_verify';
    public const LOGIN_2FA_SETUP = 'two_factor_setup';
    public const LOGIN_PENDING = 'pending';
    public const LOGIN_RATE_LIMITED = 'rate_limited';

    private const RATE_LIMIT_LOCK_MINUTES = 15;

    private PDO $pdo;
    private SettingsService $settings;
    private ?array $user = null;
    private bool $sessionTableReady = false;
    private bool $sessionControlTablesReady = false;
    private bool $sessionTimeoutEnabled = true;
    private int $sessionTimeoutSeconds = 0;
    private UserActivityLogger $activityLogger;
    private bool $rateLimitTableReady = false;
    private int $loginRateLimitThreshold = 5;
    private ?\Predis\Client $redis = null;
    private const REMEMBER_COOKIE = 'mb_remember';
    private const REMEMBER_TTL_DAYS = 30;
    private ?array $guestRole = null;

    public function __construct(PDO $pdo, SettingsService $settings)
    {
        $this->pdo = $pdo;
        $this->settings = $settings;
        $this->activityLogger = new UserActivityLogger($this->pdo);
        $this->sessionTimeoutEnabled = (bool)$this->settings->get('session_timeout_enabled', true);
        $timeoutMinutes = (int)$this->settings->get('session_timeout_minutes', 30);
        if ($timeoutMinutes < 1) {
            $timeoutMinutes = 30;
        }
        $this->sessionTimeoutSeconds = max(60, $timeoutMinutes * 60);
        $this->loginRateLimitThreshold = max(0, (int)$this->settings->get('login_rate_limit_threshold', 5));
        if (class_exists(\Predis\Client::class)) {
            $this->redis = RedisClient::connection();
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['user_id'])) {
            $this->user = $this->fetchUser((int)$_SESSION['user_id']);
            if ($this->user) {
                if ($this->hasSessionExpired()) {
                    $this->logout('session_expired');
                } else {
                    $this->refreshUserSession((int)$this->user['id']);
                    $this->syncForcedPasswordResetState($this->user);
                }
            }
        } elseif ($this->shouldUseMobileRemember()) {
            $this->attemptRememberLogin();
        }
    }

    // ---------------------------------------------------------------
    // Auth
    // ---------------------------------------------------------------
    public function login(string $username, string $password): string
    {
        $username = trim($username);
        $ipAddress = $this->clientIp();

        if ($this->isLoginRateLimited($username, $ipAddress)) {
            return self::LOGIN_RATE_LIMITED;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE username = :u LIMIT 1");
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->recordFailedLogin($username, $ipAddress);
            return self::LOGIN_INVALID;
        }

        $this->resetLoginRateLimit($username, $ipAddress);

        if (!(int)($user['is_approved'] ?? 0)) {
            return self::LOGIN_PENDING;
        }

        if ($this->shouldEnforceTwoFactor($user)) {
            $_SESSION['pending_2fa_user'] = (int)$user['id'];
            if ($this->hasTwoFactorConfigured($user)) {
                return self::LOGIN_2FA_VERIFY;
            }
            return self::LOGIN_2FA_SETUP;
        }

        $this->completeLogin((int)$user['id'], $user);
        return self::LOGIN_SUCCESS;
    }

    public function completePendingTwoFactorLogin(): bool
    {
        $pendingId = $_SESSION['pending_2fa_user'] ?? null;
        if (!$pendingId) {
            return false;
        }

        $user = $this->fetchUser((int)$pendingId);
        if (!$user) {
            return false;
        }

        $this->completeLogin((int)$pendingId, $user);
        unset($_SESSION['pending_2fa_user']);
        return true;
    }

    public function logout(string $eventType = 'logout'): void
    {
        $userSnapshot = $this->user;
        $sessionId = session_id();
        $this->deleteUserSession($sessionId ?: null);
        $this->clearRememberTokenForCookie();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }
        $timeoutLogout = ($eventType === 'session_expired');
        if ($timeoutLogout) {
            $this->setLogoutNoticeCookie('session_expired');
        } else {
            $this->clearLogoutNoticeCookie();
        }
        unset($_SESSION['force_password_reset']);
        $this->user = null;
        $this->logActivityEvent($eventType, $userSnapshot);
    }

    public function isAuthenticated(): bool
    {
        return isset($_SESSION['user_id']) && $this->user !== null;
    }

    public function currentUser(): ?array
    {
        return $this->user;
    }

    public function sessionTimeoutSeconds(): int
    {
        return $this->sessionTimeoutEnabled ? $this->sessionTimeoutSeconds : 0;
    }

    public function isSessionTimeoutEnabled(): bool
    {
        return $this->sessionTimeoutEnabled;
    }

    public function refreshSessionActivity(): void
    {
        if (!$this->isAuthenticated()) {
            return;
        }

        $this->refreshUserSession((int)$this->user['id']);
    }

    public function mustResetPassword(): bool
    {
        return !empty($_SESSION['force_password_reset']);
    }

    public function clearForcedPasswordReset(): void
    {
        unset($_SESSION['force_password_reset']);
    }

    private function completeLogin(int $userId, ?array $user = null): void
    {
        $_SESSION['user_id'] = $userId;
        $this->user = $user ?? $this->fetchUser($userId);
        $this->recordUserSession($userId);
        $this->issueRememberToken($userId);
        if ($this->user) {
            $this->syncForcedPasswordResetState($this->user);
        } else {
            unset($_SESSION['force_password_reset']);
        }
        $this->logActivityEvent('login', $this->user);
    }

    private function fetchUser(int $userId): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id = :id LIMIT 1");
        $stmt->execute(['id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    private function syncForcedPasswordResetState(array $user): void
    {
        $_SESSION['force_password_reset'] = !empty($user['force_password_reset']);
    }

    // ---------------------------------------------------------------
    // Roles
    // ---------------------------------------------------------------
    public function getUserRoles(int $userId): array
    {
        $roles = $this->fetchUserRoleNames($userId);
        if (empty($roles)) {
            $this->assignDefaultRoleIfMissing($userId);
            $roles = $this->fetchUserRoleNames($userId);
        }
        return $roles;
    }

    public function hasRole(int $userId, string $roleName): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM user_roles ur
            JOIN roles r ON ur.role_id = r.id
            WHERE ur.user_id = :uid AND LOWER(r.name) = LOWER(:rname)
        ");
        $stmt->execute(['uid' => $userId, 'rname' => $roleName]);
        $count = (int)$stmt->fetchColumn();
        if ($count === 0) {
            $this->assignDefaultRoleIfMissing($userId);
            $stmt->execute(['uid' => $userId, 'rname' => $roleName]);
            $count = (int)$stmt->fetchColumn();
        }
        return $count > 0;
    }

    private function fetchUserRoleNames(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT r.name
            FROM roles r
            JOIN user_roles ur ON ur.role_id = r.id
            WHERE ur.user_id = :uid
        ");
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    public function getUserRoleRecords(int $userId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT r.id, r.name, LOWER(r.name) AS slug
            FROM roles r
            JOIN user_roles ur ON ur.role_id = r.id
            WHERE ur.user_id = :uid
        ");
        $stmt->execute(['uid' => $userId]);
        $records = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if (empty($records)) {
            $this->assignDefaultRoleIfMissing($userId);
            $stmt->execute(['uid' => $userId]);
            $records = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }
        return $records;
    }

    private function assignDefaultRoleIfMissing(int $userId): void
    {
        try {
            $defaultRoleId = $this->pdo->prepare("SELECT id FROM roles WHERE LOWER(name) = 'user' LIMIT 1");
            $defaultRoleId->execute();
            $rid = (int)$defaultRoleId->fetchColumn();
            if (!$rid) {
                return;
            }
            // Only insert if still missing
            $check = $this->pdo->prepare("SELECT COUNT(*) FROM user_roles WHERE user_id = :uid");
            $check->execute(['uid' => $userId]);
            if ((int)$check->fetchColumn() > 0) {
                return;
            }
            $ins = $this->pdo->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (:uid, :rid)");
            $ins->execute(['uid' => $userId, 'rid' => $rid]);
        } catch (\Throwable $e) {
            // Silent fallback; do not break auth flow on insert failure.
        }
    }

    // ---------------------------------------------------------------
    // ACL
    // ---------------------------------------------------------------
    public function canAccess(string $resource, int $requiredLevel = AccessLevel::READ): bool
    {
        $mask = $this->accessLevelFor($resource);
        return AccessLevel::has($mask, $requiredLevel);
    }

    public function accessLevelFor(string $resource): int
    {
        $resource = trim($resource);
        if ($resource === '') {
            return AccessLevel::FULL;
        }
        $resourceVariants = ResourceNormalizer::variants($resource);

        $roleRecords = [];
        if ($this->isAuthenticated()) {
            $userId = (int)$this->user['id'];
            $roleRecords = $this->getUserRoleRecords($userId);
        } else {
            $guestRole = $this->guestRoleRecord();
            if ($guestRole) {
                $roleRecords = [$guestRole];
            }
        }
        if (empty($roleRecords)) {
            return AccessLevel::NONE;
        }

        $roleIds = array_column($roleRecords, 'id');
        $roleSlugs = array_column($roleRecords, 'slug');

        $isSuperAdmin = in_array('super-admin', $roleSlugs, true);
        $isAdmin = in_array('administrator', $roleSlugs, true);

        if ($isSuperAdmin) {
            return AccessLevel::FULL;
        }

        if ($isAdmin) {
            if ($this->isRestrictedAdminResource($resourceVariants)) {
                return AccessLevel::NONE;
            }
            return AccessLevel::FULL;
        }

        if ($this->isPastorSecretaryOnlyResource($resourceVariants) && !$this->hasPastorOrSecretary($roleSlugs)) {
            return AccessLevel::NONE;
        }

        if (empty($resourceVariants) || empty($roleIds)) {
            return AccessLevel::NONE;
        }

        $resourcePlaceholders = [];
        $params = [];
        foreach ($resourceVariants as $idx => $variant) {
            $placeholder = ":res{$idx}";
            $resourcePlaceholders[] = $placeholder;
            $params[$placeholder] = $variant;
        }

        $rolePlaceholders = [];
        foreach ($roleIds as $i => $roleId) {
            $placeholder = ":rid{$i}";
            $rolePlaceholders[] = $placeholder;
            $params[$placeholder] = (int)$roleId;
        }

        $sql = "
            SELECT a.access_level
            FROM acl a
            WHERE a.resource IN (" . implode(',', $resourcePlaceholders) . ")
              AND a.role_id IN (" . implode(',', $rolePlaceholders) . ")
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $levels = $stmt->fetchAll(PDO::FETCH_COLUMN);

        return AccessLevel::combine(array_map('intval', $levels));
    }

    public function ensureUserSessionStore(): void
    {
        $this->ensureSessionTable();
    }

    private function recordUserSession(int $userId): void
    {
        if ($this->enforceSessionControls($userId)) {
            return;
        }
        $this->updateSessionActivity($userId);
    }

    private function refreshUserSession(int $userId): void
    {
        if ($this->enforceSessionControls($userId)) {
            return;
        }
        $this->updateSessionActivity($userId);
    }

    private function updateSessionActivity(int $userId): void
    {
        if ($this->sessionTimeoutEnabled) {
            $_SESSION['last_activity'] = time();
        }
        $this->upsertUserSession($userId);
    }

    private function logActivityEvent(string $eventType, ?array $user = null): void
    {
        if (!isset($this->activityLogger)) {
            return;
        }
        $user = $user ?? $this->user;
        $userId = $user['id'] ?? null;
        $username = $user['username'] ?? null;
        $this->activityLogger->log($userId ? (int)$userId : null, $username, $eventType);
    }

    private function clientIp(): string
    {
        $candidates = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'REMOTE_ADDR',
        ];
        foreach ($candidates as $key) {
            if (!empty($_SERVER[$key])) {
                if ($key === 'HTTP_X_FORWARDED_FOR') {
                    $parts = explode(',', $_SERVER[$key]);
                    return trim($parts[0]);
                }
                return $_SERVER[$key];
            }
        }
        return '0.0.0.0';
    }

    private function isLoginRateLimited(string $username, string $ipAddress): bool
    {
        if ($this->loginRateLimitThreshold <= 0) {
            return false;
        }

        if ($this->usesRedisRateLimiter()) {
            $result = $this->isLoginRateLimitedRedis($username, $ipAddress);
            if ($result !== null) {
                return $result;
            }
        }

        return $this->isLoginRateLimitedDatabase($username, $ipAddress);
    }

    private function recordFailedLogin(string $username, string $ipAddress): void
    {
        if ($this->loginRateLimitThreshold <= 0) {
            return;
        }

        if ($this->usesRedisRateLimiter()) {
            $result = $this->recordFailedLoginRedis($username, $ipAddress);
            if ($result !== null) {
                return;
            }
        }
        $this->recordFailedLoginDatabase($username, $ipAddress);

        if (isset($this->activityLogger)) {
            $logUsername = $username !== '' ? $username : null;
            $this->activityLogger->log(null, $logUsername, 'login_failed');
        }
    }

    private function resetLoginRateLimit(string $username, string $ipAddress): void
    {
        if ($this->loginRateLimitThreshold <= 0) {
            return;
        }

        if ($this->usesRedisRateLimiter()) {
            $result = $this->resetLoginRateLimitRedis($username, $ipAddress);
            if ($result !== null) {
                return;
            }
        }

        $this->ensureRateLimitTable();
        $normalizedUser = $username !== '' ? $username : '__anonymous__';
        $stmt = $this->pdo->prepare("DELETE FROM login_rate_limits WHERE username = :u AND ip_address = :ip");
        $stmt->execute(['u' => $normalizedUser, 'ip' => $ipAddress]);
    }

    private function usesRedisRateLimiter(): bool
    {
        return $this->loginRateLimitThreshold > 0 && $this->redis instanceof \Predis\Client;
    }

    private function rateLimitKey(string $username, string $ipAddress): string
    {
        $normalizedUser = $username !== '' ? strtolower($username) : '__anonymous__';
        return 'login_rate_limit:' . sha1($normalizedUser . '|' . $ipAddress);
    }

    private function isLoginRateLimitedRedis(string $username, string $ipAddress): ?bool
    {
        if (!$this->redis) {
            return null;
        }
        try {
            $key = $this->rateLimitKey($username, $ipAddress);
            $lock = (int)($this->redis->hget($key, 'lock') ?? 0);
            if ($lock <= 0) {
                return false;
            }
            if ($lock > time()) {
                return true;
            }
            $this->redis->hset($key, 'lock', '0');
            return false;
        } catch (\Throwable $e) {
            $this->redis = null;
            return null;
        }
    }

    private function recordFailedLoginRedis(string $username, string $ipAddress): ?bool
    {
        if (!$this->redis) {
            return null;
        }
        try {
            $key = $this->rateLimitKey($username, $ipAddress);
            $now = time();
            $data = $this->redis->hmget($key, ['count', 'lock']);
            $lock = isset($data[1]) ? (int)$data[1] : 0;
            if ($lock > $now) {
                return true;
            }
            $count = isset($data[0]) ? (int)$data[0] : 0;
            $count++;
            if ($count >= $this->loginRateLimitThreshold) {
                $lock = $now + (self::RATE_LIMIT_LOCK_MINUTES * 60);
                $count = 0;
            } else {
                $lock = 0;
            }
            $this->redis->hmset($key, ['count' => (string)$count, 'lock' => (string)$lock]);
            $ttl = $lock > $now ? ($lock - $now) : (self::RATE_LIMIT_LOCK_MINUTES * 60);
            $this->redis->expire($key, max($ttl, self::RATE_LIMIT_LOCK_MINUTES * 60));
            return true;
        } catch (\Throwable $e) {
            $this->redis = null;
            return null;
        }
    }

    private function resetLoginRateLimitRedis(string $username, string $ipAddress): ?bool
    {
        if (!$this->redis) {
            return null;
        }
        try {
            $key = $this->rateLimitKey($username, $ipAddress);
            $this->redis->del([$key]);
            return true;
        } catch (\Throwable $e) {
            $this->redis = null;
            return null;
        }
    }

    private function isLoginRateLimitedDatabase(string $username, string $ipAddress): bool
    {
        $this->ensureRateLimitTable();
        $normalizedUser = $username !== '' ? $username : '__anonymous__';
        $stmt = $this->pdo->prepare("SELECT id, locked_until FROM login_rate_limits WHERE username = :u AND ip_address = :ip LIMIT 1");
        $stmt->execute(['u' => $normalizedUser, 'ip' => $ipAddress]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || empty($row['locked_until'])) {
            return false;
        }

        try {
            $lockedUntil = new DateTimeImmutable($row['locked_until']);
        } catch (\Throwable $e) {
            return false;
        }

        $now = new DateTimeImmutable('now');
        if ($lockedUntil > $now) {
            return true;
        }

        $this->pdo->prepare("UPDATE login_rate_limits SET failure_count = 0, locked_until = NULL WHERE id = :id")
            ->execute(['id' => $row['id']]);
        return false;
    }

    private function recordFailedLoginDatabase(string $username, string $ipAddress): void
    {
        $this->ensureRateLimitTable();
        $normalizedUser = $username !== '' ? $username : '__anonymous__';
        $stmt = $this->pdo->prepare("SELECT id, failure_count, locked_until FROM login_rate_limits WHERE username = :u AND ip_address = :ip LIMIT 1");
        $stmt->execute(['u' => $normalizedUser, 'ip' => $ipAddress]);
        $record = $stmt->fetch(PDO::FETCH_ASSOC);

        $now = new DateTimeImmutable('now');
        if ($record && !empty($record['locked_until'])) {
            try {
                $lockedUntil = new DateTimeImmutable($record['locked_until']);
                if ($lockedUntil > $now) {
                    return;
                }
            } catch (\Throwable $e) {
                // ignore parse failures
            }
        }

        $count = $record ? (int)$record['failure_count'] : 0;
        $count++;
        $lockedUntil = null;
        if ($count >= $this->loginRateLimitThreshold) {
            $lockedUntil = $now->modify('+' . self::RATE_LIMIT_LOCK_MINUTES . ' minutes');
            $count = 0;
        }

        $timestamp = $lockedUntil ? $lockedUntil->format('Y-m-d H:i:s') : null;
        if ($record) {
            $update = $this->pdo->prepare("
                UPDATE login_rate_limits
                SET failure_count = :count, locked_until = :locked, updated_at = NOW()
                WHERE id = :id
            ");
            $update->execute([
                'count' => $count,
                'locked' => $timestamp,
                'id' => $record['id'],
            ]);
        } else {
            $insert = $this->pdo->prepare("
                INSERT INTO login_rate_limits (username, ip_address, failure_count, locked_until, updated_at)
                VALUES (:u, :ip, :count, :locked, NOW())
            ");
            $insert->execute([
                'u' => $normalizedUser,
                'ip' => $ipAddress,
                'count' => $count,
                'locked' => $timestamp,
            ]);
        }
    }

    private function ensureRateLimitTable(): void
    {
        if ($this->rateLimitTableReady) {
            return;
        }

        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS login_rate_limits (
                    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    username VARCHAR(150) NOT NULL,
                    ip_address VARCHAR(45) NOT NULL,
                    failure_count INT NOT NULL DEFAULT 0,
                    locked_until DATETIME NULL,
                    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uniq_login_rate_limit (username, ip_address),
                    KEY idx_login_rate_limit_locked (locked_until)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $this->rateLimitTableReady = true;
        } catch (\Throwable $e) {
            $this->rateLimitTableReady = false;
        }
    }

    private function deleteUserSession(?string $sessionId = null): void
    {
        try {
            $this->ensureSessionTable();
            $sid = $sessionId ?? session_id();
            if (!$sid) {
                return;
            }
            $stmt = $this->pdo->prepare("DELETE FROM user_sessions WHERE session_id = :sid");
            $stmt->execute(['sid' => $sid]);
        } catch (\Throwable $e) {
            // ignore tracking failures
        }
    }

    private function upsertUserSession(int $userId): void
    {
        try {
            $this->ensureSessionTable();
            $sessionId = session_id();
            if (!$sessionId) {
                return;
            }
            $stmt = $this->pdo->prepare("
                INSERT INTO user_sessions (session_id, user_id, last_activity)
                VALUES (:sid, :uid, NOW())
                ON DUPLICATE KEY UPDATE
                    user_id = VALUES(user_id),
                    last_activity = VALUES(last_activity)
            ");
            $stmt->execute([
                'sid' => $sessionId,
                'uid' => $userId,
            ]);
        } catch (\Throwable $e) {
            // ignore tracking failures
        }
    }

    private function ensureSessionTable(): void
    {
        if ($this->sessionTableReady) {
            return;
        }

        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS user_sessions (
                    session_id VARCHAR(128) NOT NULL PRIMARY KEY,
                    user_id INT NOT NULL,
                    last_activity DATETIME NOT NULL,
                    INDEX idx_user_sessions_user (user_id),
                    INDEX idx_user_sessions_activity (last_activity)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $this->sessionTableReady = true;
        } catch (\Throwable $e) {
            $this->sessionTableReady = false;
        }
    }

    public function ensureSessionControlTables(): void
    {
        if ($this->sessionControlTablesReady) {
            return;
        }

        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS user_session_blocks (
                    user_id INT NOT NULL PRIMARY KEY,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_session_blocks_created (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS user_session_kills (
                    session_id VARCHAR(128) NOT NULL PRIMARY KEY,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_session_kills_created (created_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $this->sessionControlTablesReady = true;
        } catch (\Throwable $e) {
            $this->sessionControlTablesReady = false;
        }
    }

    /**
     * Returns true when the current session should be terminated.
     */
    private function enforceSessionControls(int $userId): bool
    {
        $this->ensureSessionControlTables();
        $sid = session_id();
        if ($sid === '') {
            return false;
        }

        try {
            $stmt = $this->pdo->prepare("SELECT 1 FROM user_session_kills WHERE session_id = :sid LIMIT 1");
            $stmt->execute(['sid' => $sid]);
            if ($stmt->fetchColumn()) {
                $this->pdo->prepare("DELETE FROM user_session_kills WHERE session_id = :sid")->execute(['sid' => $sid]);
                $this->logout('session_terminated');
                return true;
            }

            $stmt = $this->pdo->prepare("SELECT 1 FROM user_session_blocks WHERE user_id = :uid LIMIT 1");
            $stmt->execute(['uid' => $userId]);
            if ($stmt->fetchColumn()) {
                $this->logout('session_locked');
                return true;
            }
        } catch (\Throwable $ignored) {
        }

        return false;
    }

    private function shouldUseMobileRemember(): bool
    {
        return (bool)$this->settings->get('mobile_remember_enabled', false) && $this->isMobileUserAgent();
    }

    private function isMobileUserAgent(): bool
    {
        $ua = strtolower($this->userAgent());
        return (bool)preg_match('/(iphone|ipad|ipod|android|windows phone|mobile)/', $ua);
    }

    private function userAgent(): string
    {
        return (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    private function rememberUserAgentHash(): string
    {
        return hash('sha256', $this->userAgent());
    }

    private function ensureRememberTable(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        try {
            $this->pdo->exec("
                CREATE TABLE IF NOT EXISTS user_remember_tokens (
                    selector VARCHAR(64) NOT NULL PRIMARY KEY,
                    user_id INT NOT NULL,
                    token_hash CHAR(64) NOT NULL,
                    user_agent_hash CHAR(64) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_user_remember_user (user_id),
                    INDEX idx_user_remember_expires (expires_at)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            $ready = true;
        } catch (\Throwable $e) {
            $ready = false;
        }
    }

    private function attemptRememberLogin(): void
    {
        $cookie = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (!$cookie) {
            return;
        }
        [$selector, $token] = array_pad(explode(':', $cookie, 2), 2, '');
        if ($selector === '' || $token === '') {
            $this->clearRememberTokenForCookie();
            return;
        }

        $this->ensureRememberTable();
        try {
            $this->pdo->prepare('DELETE FROM user_remember_tokens WHERE expires_at < NOW()')->execute();
        } catch (\Throwable $ignored) {
        }

        try {
            $stmt = $this->pdo->prepare("SELECT user_id, token_hash, user_agent_hash, expires_at FROM user_remember_tokens WHERE selector = :sel LIMIT 1");
            $stmt->execute(['sel' => $selector]);
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$row) {
                $this->clearRememberTokenForCookie();
                return;
            }
            if (strtotime($row['expires_at'] ?? '') <= time()) {
                $this->deleteRememberSelector($selector);
                $this->clearRememberTokenForCookie();
                return;
            }
            if (!hash_equals($row['token_hash'], hash('sha256', $token))) {
                $this->deleteRememberSelector($selector);
                $this->clearRememberTokenForCookie();
                return;
            }
            if (!hash_equals($row['user_agent_hash'], $this->rememberUserAgentHash())) {
                $this->deleteRememberSelector($selector);
                $this->clearRememberTokenForCookie();
                return;
            }

            $user = $this->fetchUser((int)$row['user_id']);
            if (!$user) {
                $this->deleteRememberSelector($selector);
                $this->clearRememberTokenForCookie();
                return;
            }

            $this->deleteRememberSelector($selector);
            $this->issueRememberToken((int)$row['user_id']);
            $this->completeLogin((int)$row['user_id'], $user);
        } catch (\Throwable $ignored) {
        }
    }

    private function issueRememberToken(int $userId): void
    {
        if (!$this->shouldUseMobileRemember()) {
            return;
        }
        $this->ensureRememberTable();
        $selector = bin2hex(random_bytes(16));
        $token = bin2hex(random_bytes(32));
        $expires = time() + (self::REMEMBER_TTL_DAYS * 86400);
        $hash = hash('sha256', $token);
        $uaHash = $this->rememberUserAgentHash();

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO user_remember_tokens (selector, user_id, token_hash, user_agent_hash, expires_at)
                VALUES (:sel, :uid, :hash, :ua, FROM_UNIXTIME(:exp))
            ");
            $stmt->execute([
                'sel' => $selector,
                'uid' => $userId,
                'hash' => $hash,
                'ua' => $uaHash,
                'exp' => $expires,
            ]);
        } catch (\Throwable $ignored) {
            return;
        }

        $this->setRememberCookie("{$selector}:{$token}", $expires);
    }

    private function deleteRememberSelector(string $selector): void
    {
        try {
            $stmt = $this->pdo->prepare("DELETE FROM user_remember_tokens WHERE selector = :sel");
            $stmt->execute(['sel' => $selector]);
        } catch (\Throwable $ignored) {
        }
    }

    private function clearRememberTokenForCookie(): void
    {
        $cookie = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if ($cookie) {
            [$selector] = array_pad(explode(':', $cookie, 2), 2, '');
            if ($selector) {
                $this->deleteRememberSelector($selector);
            }
        }
        $this->clearRememberCookie();
    }

    private function setRememberCookie(string $value, int $expires): void
    {
        $params = [
            'expires' => $expires,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        setcookie(self::REMEMBER_COOKIE, $value, $params);
        $_COOKIE[self::REMEMBER_COOKIE] = $value;
    }

    private function clearRememberCookie(): void
    {
        $params = [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        setcookie(self::REMEMBER_COOKIE, '', $params);
        unset($_COOKIE[self::REMEMBER_COOKIE]);
    }

    private function shouldEnforceTwoFactor(array $user): bool
    {
        $forceTwoFactor = (bool)$this->settings->get('force_two_factor', false);
        $mode = $forceTwoFactor ? 'required' : strtolower((string)$this->settings->get('two_factor_mode', 'off'));
        $userRequired = (int)($user['two_factor_required'] ?? 0) === 1;
        $userEnabled = $this->hasTwoFactorConfigured($user) && (int)($user['two_factor_enabled'] ?? 0) === 1;

        if ($forceTwoFactor || $userRequired) {
            return true;
        }

        if ($mode === 'required') {
            return true;
        }

        if ($userEnabled) {
            return true;
        }

        return false;
    }

    private function hasTwoFactorConfigured(array $user): bool
    {
        return !empty($user['two_factor_secret']);
    }

    private function hasSessionExpired(): bool
    {
        if (!$this->sessionTimeoutEnabled) {
            return false;
        }

        if (!$this->isAuthenticated()) {
            return false;
        }

        $lastActivity = isset($_SESSION['last_activity']) ? (int)$_SESSION['last_activity'] : 0;
        if ($lastActivity <= 0) {
            return false;
        }

        return (time() - $lastActivity) >= $this->sessionTimeoutSeconds;
    }

    private function setLogoutNoticeCookie(string $value): void
    {
        $this->writeLogoutNoticeCookie($value, time() + 300);
    }

    private function clearLogoutNoticeCookie(): void
    {
        $this->writeLogoutNoticeCookie('', time() - 3600);
    }

    private function writeLogoutNoticeCookie(string $value, int $expires): void
    {
        if (headers_sent()) {
            return;
        }

        setcookie('session_notice', $value, [
            'expires' => $expires,
            'path' => '/',
            'secure' => $this->isSecureRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private function isSecureRequest(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }

        return isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443;
    }

    private function isRestrictedAdminResource(array $resourceVariants): bool
    {
        foreach ($resourceVariants as $variant) {
            $normalized = ltrim(strtolower($variant), '/');
            if ($normalized === 'admin/developer_reset' || $normalized === 'admin/admin_log' || $normalized === 'admin/logs') {
                return true;
            }
        }
        return false;
    }

    private function isPastorSecretaryOnlyResource(array $resourceVariants): bool
    {
        $allowed = [
            'pastor/prayer-requests',
            'admin/pastor/calendar',
            'admin/pastor/office-hours',
        ];
        foreach ($resourceVariants as $variant) {
            $normalized = ltrim(strtolower($variant), '/');
            if (in_array($normalized, $allowed, true)) {
                return true;
            }
        }
        return false;
    }

    private function hasPastorOrSecretary(array $roleSlugs): bool
    {
        return in_array('pastor', $roleSlugs, true) || in_array('secretary', $roleSlugs, true);
    }

    public function guestRoleRecord(): ?array
    {
        if ($this->guestRole !== null) {
            return $this->guestRole;
        }
        try {
            $stmt = $this->pdo->prepare("SELECT id, name, LOWER(name) AS slug FROM roles WHERE LOWER(name) = 'guest' LIMIT 1");
            $stmt->execute();
            $this->guestRole = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (\Throwable $e) {
            $this->guestRole = null;
        }
        return $this->guestRole;
    }
}
