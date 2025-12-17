<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for AnalyticsService.
 */
namespace App\Services;

use PDO;

class AnalyticsService
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function systemOverview(): array
    {
        $loadAverage = function_exists('sys_getloadavg') ? sys_getloadavg() : null;
        $cpuLoad = $loadAverage[0] ?? null;
        $cpuPercent = null;
        if ($cpuLoad !== null) {
            $cores = $this->cpuCount();
            if ($cores > 0) {
                $cpuPercent = round(min(100, ($cpuLoad / $cores) * 100), 1);
            }
        }

        $memoryUsage = memory_get_usage(true);
        $memoryLimit = $this->memoryLimitBytes();
        $memoryPercent = null;
        if ($memoryLimit > 0) {
            $memoryPercent = round(min(100, ($memoryUsage / $memoryLimit) * 100), 1);
        }

        $diskPath = base_path();
        $diskTotal = @disk_total_space($diskPath) ?: null;
        $diskFree = @disk_free_space($diskPath) ?: null;
        $diskUsedPercent = null;
        if ($diskTotal && $diskFree !== null) {
            $diskUsedPercent = round(min(100, (($diskTotal - $diskFree) / $diskTotal) * 100), 1);
        }

        return [
            'php_version' => PHP_VERSION,
            'server' => php_uname('n'),
            'cpu_load' => $cpuLoad,
            'cpu_percent' => $cpuPercent,
            'memory_usage' => $memoryUsage,
            'memory_limit' => $memoryLimit,
            'memory_percent' => $memoryPercent,
            'disk_total' => $diskTotal,
            'disk_free' => $diskFree,
            'disk_used_percent' => $diskUsedPercent,
            'uptime' => $this->uptimeHuman(),
            'recent_errors' => $this->recentErrors(),
        ];
    }

    public function userAccess(int $days = 30): array
    {
        $days = max(1, min(90, $days));
        $windowSql = "DATE_SUB(NOW(), INTERVAL {$days} DAY)";

        $totalRequests = $this->scalar("SELECT COUNT(*) FROM audit_logs WHERE created_at >= {$windowSql}");
        $uniqueVisitors = $this->scalar("SELECT COUNT(DISTINCT COALESCE(user_id, 0)) FROM audit_logs WHERE created_at >= {$windowSql}");
        $guestTraffic = $this->scalar("SELECT COUNT(*) FROM audit_logs WHERE created_at >= {$windowSql} AND (user_id IS NULL OR user_id = 0)");

        $topUsersStmt = $this->pdo->query("
            SELECT COALESCE(username, 'Guest') AS label, COUNT(*) AS hits
            FROM audit_logs
            WHERE created_at >= {$windowSql}
            GROUP BY label
            ORDER BY hits DESC
            LIMIT 5
        ");
        $topUsers = $topUsersStmt ? $topUsersStmt->fetchAll(PDO::FETCH_ASSOC) : [];

        $topPathsStmt = $this->pdo->query("
            SELECT path, COUNT(*) AS hits
            FROM audit_logs
            WHERE created_at >= {$windowSql}
            GROUP BY path
            ORDER BY hits DESC
            LIMIT 5
        ");
        $topPaths = $topPathsStmt ? $topPathsStmt->fetchAll(PDO::FETCH_ASSOC) : [];

        return [
            'window_days' => $days,
            'total_requests' => $totalRequests,
            'unique_visitors' => $uniqueVisitors,
            'guest_requests' => $guestTraffic,
            'top_users' => $topUsers,
            'top_paths' => $topPaths,
        ];
    }

    public function peakLoad(int $hours = 168): array
    {
        $hours = max(1, min(720, $hours));
        $windowSql = "DATE_SUB(NOW(), INTERVAL {$hours} HOUR)";

        $stmt = $this->pdo->query("
            SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H:00:00') AS bucket, COUNT(*) AS hits
            FROM audit_logs
            WHERE created_at >= {$windowSql}
            GROUP BY bucket
            ORDER BY bucket DESC
        ");

        $buckets = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $peak = null;
        foreach ($buckets as $bucket) {
            if ($peak === null || (int)$bucket['hits'] > (int)$peak['hits']) {
                $peak = $bucket;
            }
        }

        return [
            'hours' => $hours,
            'buckets' => $buckets,
            'peak' => $peak,
        ];
    }

    private function recentErrors(): array
    {
        $stmt = $this->pdo->query("
            SELECT level, COUNT(*) AS total
            FROM error_logs
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY level
        ");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    private function cpuCount(): int
    {
        if (defined('PHP_WINDOWS_VERSION_MAJOR')) {
            $env = getenv('NUMBER_OF_PROCESSORS');
            return $env ? (int)$env : 0;
        }

        $count = (int)@shell_exec('nproc 2>/dev/null');
        if ($count > 0) {
            return $count;
        }

        $cpuinfo = @file('/proc/cpuinfo');
        if ($cpuinfo) {
            $cores = 0;
            foreach ($cpuinfo as $line) {
                if (stripos($line, 'processor') === 0) {
                    $cores++;
                }
            }
            return $cores;
        }

        return 0;
    }

    private function memoryLimitBytes(): int
    {
        $limit = ini_get('memory_limit');
        if (!$limit || $limit == -1) {
            return 0;
        }

        $unit = strtolower(substr($limit, -1));
        $value = (int)$limit;
        return match ($unit) {
            'g' => $value * 1024 * 1024 * 1024,
            'm' => $value * 1024 * 1024,
            'k' => $value * 1024,
            default => (int)$limit,
        };
    }

    private function uptimeHuman(): ?string
    {
        if (PHP_OS_FAMILY === 'Windows') {
            return null;
        }

        $contents = @file_get_contents('/proc/uptime');
        if (!$contents) {
            return null;
        }
        $seconds = (int)floatval(explode(' ', trim($contents))[0]);
        if ($seconds <= 0) {
            return null;
        }

        $days = intdiv($seconds, 86400);
        $seconds %= 86400;
        $hours = intdiv($seconds, 3600);
        $seconds %= 3600;
        $minutes = intdiv($seconds, 60);

        $parts = [];
        if ($days) {
            $parts[] = "{$days}d";
        }
        if ($hours || !empty($parts)) {
            $parts[] = "{$hours}h";
        }
        $parts[] = "{$minutes}m";

        return implode(' ', $parts);
    }

    private function scalar(string $query): int
    {
        try {
            return (int)$this->pdo->query($query)->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

