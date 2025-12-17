<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Models
 * @brief    Model for FormNotification.
 */
namespace App\Models;

use PDO;

class FormNotification extends BaseModel
{
    protected string $table = 'form_notifications';
    protected array $fillable = [
        'form_id',
        'recipient_email',
        'role_id',
        'field_value',
        'subject_template',
        'body_template',
        'is_active',
    ];

    public function activeForForm(int $formId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM {$this->table}
            WHERE form_id = :fid AND is_active = 1
        ");
        $stmt->execute(['fid' => $formId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
