<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Core
 * @brief    Core component for Request.
 */
namespace App\Core;

class Request
{
    private string $method;
    private string $uri;
    private array $query;
    private array $body;
    private array $files;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $this->uri = $path ?: '/';
        $this->query = $_GET;
        $this->body = $_POST;
        $this->files = $_FILES;

        $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
        if ($this->method === 'POST' && is_string($contentType) && str_contains(strtolower($contentType), 'application/json')) {
            $decoded = json_decode($this->rawBody(), true);
            if (is_array($decoded)) {
                $this->body = array_merge($this->body, $decoded);
            }
        }
    }

    public function method(): string
    {
        return $this->method;
    }

    public function uri(): string
    {
        return $this->uri;
    }

    public function query(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    public function input(string $key = null, $default = null)
    {
        if ($key === null) {
            return $this->body;
        }

        return $this->body[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->body);
    }

    public function file(string $key): ?array
    {
        return $this->files[$key] ?? null;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function rawBody(): string
    {
        static $raw = null;
        if ($raw === null) {
            $raw = file_get_contents('php://input') ?: '';
        }
        return $raw;
    }

    public function pageKey(): string
    {
        $path = trim($this->uri, '/');
        if ($path === '') {
            return 'home';
        }

        // Keep full path keys like "pastor/news" or "admin/updates"; only strip legacy "pages/" prefix.
        $normalized = preg_replace('#^pages/#', '', $path);
        $normalized = preg_replace('/\\.php$/', '', $normalized);
        $normalized = trim($normalized, '/');

        return $normalized ?: 'home';
    }

    public function isSecure(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
            return true;
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
            return true;
        }

        return false;
    }
}
