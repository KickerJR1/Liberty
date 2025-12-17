<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Support
 * @brief    Support utility for PastorAppointmentTemplate.
 */
namespace App\Support;

class PastorAppointmentTemplate
{
    public const STATUSES = ['accepted', 'denied', 'suggested', 'deleted'];

    public static function defaults(): array
    {
        return [
            'accepted' => [
                'subject' => 'Your appointment for {{topic}} was approved',
                'body' => "Hello {{requester_name}},\n\n{{pastor_name}} approved your appointment about {{topic}} for {{requested_time}}.\n{{reply_message}}\n\nWe look forward to seeing you,\n{{site_name}}",
            ],
            'denied' => [
                'subject' => 'Update on your appointment request for {{topic}}',
                'body' => "Hello {{requester_name}},\n\nWe're sorry, but {{pastor_name}} was unable to accept your request for {{topic}} scheduled on {{requested_time}}.\n{{reply_message}}\n\nPlease reach out or submit another request any time.\n{{site_name}}",
            ],
            'suggested' => [
                'subject' => '{{pastor_name}} suggested a new time for {{topic}}',
                'body' => "Hello {{requester_name}},\n\n{{pastor_name}} proposed {{suggested_time}} for your appointment about {{topic}}. Use the links below to respond:\nAccept: {{accept_url}}\nDecline: {{decline_url}}\n\n{{reply_message}}\n\nThank you,\n{{site_name}}",
            ],
            'deleted' => [
                'subject' => 'Your appointment request was removed',
                'body' => "Hello {{requester_name}},\n\nThe appointment request for {{topic}} on {{requested_time}} was deleted by {{pastor_name}}.\n{{reply_message}}\n\nIf you still need to meet, please submit another request.\n{{site_name}}",
            ],
        ];
    }

    public static function resolve($stored): array
    {
        $defaults = self::defaults();
        if (!is_array($stored)) {
            return $defaults;
        }
        foreach ($defaults as $status => $template) {
            if (!isset($stored[$status]) || !is_array($stored[$status])) {
                continue;
            }
            $subject = trim((string)($stored[$status]['subject'] ?? ''));
            $body = trim((string)($stored[$status]['body'] ?? ''));
            if ($subject !== '') {
                $defaults[$status]['subject'] = mb_substr($subject, 0, 180);
            }
            if ($body !== '') {
                $defaults[$status]['body'] = mb_substr($body, 0, 5000);
            }
        }
        return $defaults;
    }

    public static function sanitizeInput($input): array
    {
        $resolved = self::defaults();
        if (!is_array($input)) {
            return $resolved;
        }
        foreach ($resolved as $status => &$template) {
            $submitted = $input[$status] ?? [];
            if (!is_array($submitted)) {
                continue;
            }
            $subject = trim((string)($submitted['subject'] ?? ''));
            $body = trim((string)($submitted['body'] ?? ''));
            if ($subject !== '') {
                $template['subject'] = mb_substr($subject, 0, 180);
            }
            if ($body !== '') {
                $template['body'] = mb_substr($body, 0, 5000);
            }
        }
        unset($template);
        return $resolved;
    }
}
