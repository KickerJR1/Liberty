<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Models
 * @brief    Model for FormSubmission.
 */
namespace App\Models;

use PDO;

class FormSubmission extends BaseModel
{
    protected string $table = 'form_submissions';
    protected array $fillable = [
        'form_id',
        'submission_uuid',
        'submitted_at',
        'submitted_by',
        'ip_address',
        'user_agent',
    ];

    public function forForm(int $formId, int $limit = 100, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM {$this->table}
            WHERE form_id = :fid
            ORDER BY submitted_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $stmt->bindValue(':fid', $formId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
