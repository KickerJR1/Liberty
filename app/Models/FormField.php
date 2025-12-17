<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Models
 * @brief    Model for FormField.
 */
namespace App\Models;

use PDO;

class FormField extends BaseModel
{
    protected string $table = 'form_fields';
    protected array $fillable = [
        'form_id',
        'page_id',
        'field_name',
        'label',
        'type',
        'placeholder',
        'help_text',
        'options_json',
        'validation_rules_json',
        'css_class',
        'order_index',
        'is_required',
    ];

    public function fieldsForForm(int $formId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM {$this->table}
            WHERE form_id = :fid
            ORDER BY order_index ASC, id ASC
        ");
        $stmt->execute(['fid' => $formId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function fieldsForPage(int $pageId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM {$this->table}
            WHERE page_id = :pid
            ORDER BY order_index ASC, id ASC
        ");
        $stmt->execute(['pid' => $pageId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
