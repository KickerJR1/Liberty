<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for FormNotificationService.
 */
namespace App\Services;

use App\Lib\Mailer;
use PDO;

class FormNotificationService
{
    private PDO $pdo;
    private Mailer $mailer;

    public function __construct(PDO $pdo, array $mailConfig = [])
    {
        $this->pdo = $pdo;
        $this->mailer = new Mailer($mailConfig);
    }

    public function send(array $form, array $notifications, array $submission, array $valuesByField, array $fields = []): void
    {
        $submitterEmail = $this->findSubmitterEmail($valuesByField, $fields);
        foreach ($notifications as $notification) {
            if (empty($notification['is_active'])) {
                continue;
            }

            $recipients = $this->resolveRecipients($notification, $valuesByField);
            if ($submitterEmail) {
                $recipients[] = $submitterEmail;
            }
            $recipients = array_values(array_unique(array_filter($recipients)));
            if (empty($recipients)) {
                continue;
            }

            $subject = $this->renderTemplate($notification['subject_template'] ?? '', $form, $submission, $valuesByField);
            $body = $this->renderTemplate($notification['body_template'] ?? '', $form, $submission, $valuesByField);
            if (!$subject || !$body) {
                continue;
            }

            $this->mailer->send($recipients, $subject, $body, true);
        }
    }

    private function findSubmitterEmail(array $valuesByField, array $fields): ?string
    {
        // Prefer fields explicitly marked as email type.
        foreach ($fields as $field) {
            $type = strtolower((string)($field['type'] ?? ''));
            if ($type !== 'email') {
                continue;
            }
            $name = $field['field_name'] ?? null;
            if (!$name) {
                continue;
            }
            $candidate = $valuesByField[$name] ?? null;
            if (is_array($candidate)) {
                $candidate = reset($candidate);
            }
            $candidate = is_string($candidate) ? trim($candidate) : $candidate;
            if ($candidate && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                return $candidate;
            }
        }

        // Fallback: first valid email in the submitted values.
        foreach ($valuesByField as $val) {
            if (is_array($val)) {
                $val = reset($val);
            }
            $val = is_string($val) ? trim($val) : $val;
            if ($val && filter_var($val, FILTER_VALIDATE_EMAIL)) {
                return $val;
            }
        }

        return null;
    }

    private function resolveRecipients(array $notification, array $valuesByField): array
    {
        $recipients = [];
        if (!empty($notification['recipient_email'])) {
            $recipients[] = $notification['recipient_email'];
        }

        if (!empty($notification['role_id'])) {
            $stmt = $this->pdo->prepare("
                SELECT DISTINCT u.email
                FROM users u
                INNER JOIN user_roles ur ON ur.user_id = u.id
                WHERE ur.role_id = :rid AND u.email IS NOT NULL AND u.email <> ''
            ");
            $stmt->execute(['rid' => (int)$notification['role_id']]);
            $emails = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $recipients = array_merge($recipients, $emails ?: []);
        }

        if (!empty($notification['field_value'])) {
            $fieldName = $notification['field_value'];
            if (!empty($valuesByField[$fieldName]) && filter_var($valuesByField[$fieldName], FILTER_VALIDATE_EMAIL)) {
                $recipients[] = $valuesByField[$fieldName];
            }
        }

        $recipients = array_values(array_unique(array_filter($recipients)));
        return $recipients;
    }

    private function renderTemplate(string $template, array $form, array $submission, array $values): string
    {
        $replacements = [];
        foreach ($values as $name => $value) {
            $replacements['{{' . $name . '}}'] = is_array($value) ? implode(', ', $value) : (string)$value;
        }

        $replacements['{{form.name}}'] = $form['name'] ?? '';
        $replacements['{{form.slug}}'] = $form['slug'] ?? '';
        $replacements['{{submission.id}}'] = $submission['id'] ?? '';
        $replacements['{{submission.uuid}}'] = $submission['uuid'] ?? '';
        $replacements['{{submitted_at}}'] = $submission['submitted_at'] ?? date('Y-m-d H:i:s');

        return strtr($template, $replacements);
    }
}
