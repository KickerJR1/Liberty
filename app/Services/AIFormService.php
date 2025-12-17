<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for AIFormService.
 */
namespace App\Services;

class AIFormService
{
    public function suggest(string $description): array
    {
        $description = trim($description);
        if ($description === '') {
            return [];
        }

        $suggestions = [];

        $lower = strtolower($description);
        if (str_contains($lower, 'contact') || str_contains($lower, 'reach')) {
            $suggestions[] = $this->field('full_name', 'Full Name', 'text', true, ['min_length' => 2], 'Tell us who you are.');
            $suggestions[] = $this->field('email', 'Email', 'email', true, ['type' => 'email'], 'We will reply to this address.');
            $suggestions[] = $this->field('phone', 'Phone', 'text', false, ['pattern' => '/^[0-9\\-\\+\\s\\(\\)]+$/'], 'Optional but helpful for quick follow-up.');
            $suggestions[] = $this->field('message', 'Message', 'textarea', true, ['min_length' => 10], 'Share how we can help.');
        }

        if (str_contains($lower, 'rsvp') || str_contains($lower, 'event')) {
            $suggestions[] = $this->field('attending', 'Will you attend?', 'select', true, [], null, ['yes' => 'Yes', 'maybe' => 'Maybe', 'no' => 'No']);
            $suggestions[] = $this->field('guests', 'Number of Guests', 'number', false, ['min_value' => 0, 'max_value' => 20], 'How many will join you?');
        }

        if (empty($suggestions)) {
            $suggestions[] = $this->field('name', 'Name', 'text', true, ['min_length' => 2]);
            $suggestions[] = $this->field('email', 'Email', 'email', false, ['type' => 'email']);
            $suggestions[] = $this->field('details', 'Details', 'textarea', true, ['min_length' => 10], 'Add any details that will help us respond.');
        }

        return $suggestions;
    }

    private function field(string $name, string $label, string $type, bool $required, array $rules = [], ?string $help = null, array $options = []): array
    {
        return [
            'field_name' => $name,
            'label' => $label,
            'type' => $type,
            'is_required' => $required ? 1 : 0,
            'validation_rules' => $rules,
            'help_text' => $help,
            'options' => $options,
        ];
    }
}
