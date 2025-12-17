<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for ErrorLogger.
 */
namespace App\Services;

use App\Core\Auth;
use App\Core\Request;
use PDO;
use PDOException;
use Throwable;

class ErrorLogger
{
    private PDO $pdo;
    private Auth $auth;
    private Request $request;

    public function __construct(PDO $pdo, Auth $auth, Request $request)
    {
        $this->pdo = $pdo;
        $this->auth = $auth;
        $this->request = $request;
    }

    /**
     * Log an arbitrary message as an error entry.
     *
     * @return int|null Inserted row ID or null when logging fails.
     */
    public function log(string $level, string $message, array $context = []): ?int
    {
        $record = $this->buildRecord($level, $message, $context);

        try {
            $columns = array_keys($record);
            $placeholders = array_map(fn ($column) => ':' . $column, $columns);

            $sql = sprintf(
                'INSERT INTO error_logs (%s) VALUES (%s)',
                implode(', ', array_map([$this, 'quote'], $columns)),
                implode(', ', $placeholders)
            );

            $stmt = $this->pdo->prepare($sql);
            foreach ($record as $column => $value) {
                $stmt->bindValue(':' . $column, $value);
            }
            $stmt->execute();

            return (int)$this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('[ErrorLogger] Unable to write error log: ' . $e->getMessage());
            return null;
        }
    }

    public function logThrowable(Throwable $throwable, array $context = []): ?int
    {
        $context = array_merge([
            'status_code' => $this->resolveStatusCode($throwable),
            'class_name' => get_class($throwable),
            'file' => $throwable->getFile(),
            'line' => $throwable->getLine(),
            'stack_trace' => $throwable->getTraceAsString(),
        ], $context);

        $trace = $throwable->getTrace()[0] ?? [];
        if (!isset($context['class_name']) && isset($trace['class'])) {
            $context['class_name'] = $trace['class'];
        }
        if (!isset($context['method_name']) && isset($trace['function']) && isset($trace['class'])) {
            $context['method_name'] = $trace['class'] . '::' . $trace['function'];
        }
        if (!isset($context['function_name']) && isset($trace['function'])) {
            $context['function_name'] = $trace['function'];
        }

        return $this->log('error', $throwable->getMessage(), $context);
    }

    private function buildRecord(string $level, string $message, array $context): array
    {
        $user = $this->auth->currentUser();

        $record = [
            'level' => strtolower($level),
            'message' => $message,
            'context' => $this->encodeContext($context),
            'stack_trace' => $context['stack_trace'] ?? null,
            'class_name' => $context['class_name'] ?? null,
            'method_name' => $context['method_name'] ?? null,
            'function_name' => $context['function_name'] ?? null,
            'file' => $context['file'] ?? null,
            'line' => $context['line'] ?? null,
            'status_code' => $context['status_code'] ?? null,
            'request_uri' => $this->request->uri(),
            'http_method' => $this->request->method(),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'status' => $context['status'] ?? 'open',
            'resolution_note' => $context['resolution_note'] ?? null,
            'user_id' => $user['id'] ?? null,
            'username' => $user['username'] ?? null,
        ];

        if (!empty($context['override_request_uri'])) {
            $record['request_uri'] = $context['override_request_uri'];
        }

        return $record;
    }

    private function encodeContext(array $context): ?string
    {
        if (empty($context)) {
            return null;
        }

        try {
            return json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            return null;
        }
    }

    private function resolveStatusCode(Throwable $throwable): int
    {
        $code = (int)$throwable->getCode();
        if ($code >= 400 && $code <= 599) {
            return $code;
        }
        return 500;
    }

    private function quote(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }
}
