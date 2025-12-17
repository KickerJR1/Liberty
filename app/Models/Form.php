<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Models
 * @brief    Model for Form.
 */
namespace App\Models;

use PDO;

class Form extends BaseModel
{
    protected string $table = 'forms';
    protected array $fillable = [
        'uuid',
        'name',
        'slug',
        'description',
        'status',
        'is_public',
        'require_login',
        'captcha_enabled',
        'multi_page',
        'theme',
        'custom_css',
        'created_by',
        'updated_by',
    ];

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE slug = :slug LIMIT 1");
        $stmt->execute(['slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function search(?string $status = null): array
    {
        if ($status) {
            $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE status = :status ORDER BY updated_at DESC");
            $stmt->execute(['status' => $status]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        }

        $stmt = $this->pdo->query("SELECT * FROM {$this->table} ORDER BY updated_at DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
