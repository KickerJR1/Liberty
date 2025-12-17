<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Models
 * @brief    Model for FormAcl.
 */
namespace App\Models;

use PDO;

class FormAcl extends BaseModel
{
    protected string $table = 'form_acl';
    protected array $fillable = [
        'form_id',
        'role_id',
        'permission',
    ];

    public function permissionsForForm(int $formId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM {$this->table}
            WHERE form_id = :fid
        ");
        $stmt->execute(['fid' => $formId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
