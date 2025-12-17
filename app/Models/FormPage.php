<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Models
 * @brief    Model for FormPage.
 */
namespace App\Models;

use PDO;

class FormPage extends BaseModel
{
    protected string $table = 'form_pages';
    protected array $fillable = [
        'form_id',
        'page_number',
        'title',
        'description',
    ];

    public function pagesForForm(int $formId): array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->table} WHERE form_id = :fid ORDER BY page_number ASC");
        $stmt->execute(['fid' => $formId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
