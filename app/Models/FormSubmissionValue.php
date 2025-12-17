<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Models
 * @brief    Model for FormSubmissionValue.
 */
namespace App\Models;

class FormSubmissionValue extends BaseModel
{
    protected string $table = 'form_submission_values';
    protected array $fillable = [
        'submission_id',
        'field_id',
        'field_name',
        'value',
    ];
}
