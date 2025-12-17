<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for FormValidator.
 */
namespace App\Services;

class FormValidator
{
    public function validate(array $fields, array $input): array
    {
        $errors = [];
        $clean = [];

        foreach ($fields as $field) {
            $name = $field['field_name'];
            $value = $input[$name] ?? null;
            $isRequired = !empty($field['is_required']);
            $rules = $field['validation_rules'] ?? [];
            $type = strtolower($field['type'] ?? 'text');

            if ($type === 'text_block') {
                // Content-only blocks do not collect user input.
                continue;
            }

            if ($type === 'repeatable_list') {
                $value = is_array($value) ? array_map(static fn($v) => trim((string)$v), $value) : [];
                $value = array_values(array_filter($value, static fn($v) => $v !== ''));
                if ($isRequired && empty($value)) {
                    $errors[$name][] = 'Please add at least one item.';
                }
                $clean[$name] = $value;
                continue;
            }

            if ($type === 'checkbox' && is_array($value)) {
                $value = array_values(array_filter($value, static fn($v) => $v !== ''));
            }

            if ($isRequired && ($value === null || $value === '' || (is_array($value) && count($value) === 0))) {
                $errors[$name][] = 'This field is required.';
            }

            if ($value !== null && $value !== '' && !is_array($value)) {
                $value = trim((string)$value);
            }

            $typeRule = $rules['type'] ?? null;
            if ($typeRule === 'email' || $type === 'email') {
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$name][] = 'Please enter a valid email address.';
                }
            } elseif ($typeRule === 'phone' || $type === 'phone') {
                if ($value && !preg_match('/^[0-9\\-\\+\\s\\(\\)\\.]{7,20}$/', $value)) {
                    $errors[$name][] = 'Please enter a valid phone number.';
                }
            }

            if (($rules['type'] ?? null) === 'number' || $type === 'number') {
                if ($value !== null && $value !== '' && !is_numeric($value)) {
                    $errors[$name][] = 'Please enter a numeric value.';
                }
            }

            if (isset($rules['min_length']) && $value !== null && strlen((string)$value) < (int)$rules['min_length']) {
                $errors[$name][] = 'Must be at least ' . (int)$rules['min_length'] . ' characters.';
            }
            if (isset($rules['max_length']) && $value !== null && strlen((string)$value) > (int)$rules['max_length']) {
                $errors[$name][] = 'Must be at most ' . (int)$rules['max_length'] . ' characters.';
            }
            if (isset($rules['min_value']) && is_numeric($value) && $value < $rules['min_value']) {
                $errors[$name][] = 'Value is too low.';
            }
            if (isset($rules['max_value']) && is_numeric($value) && $value > $rules['max_value']) {
                $errors[$name][] = 'Value is too high.';
            }
            if (!empty($rules['pattern']) && $value !== null && $value !== '') {
                $pattern = $rules['pattern'];
                if (@preg_match($pattern, '') !== false && !preg_match($pattern, (string)$value)) {
                    $errors[$name][] = 'Does not match the required format.';
                }
            }

            if (!empty($rules['date']) && $value) {
                if (strtotime($value) === false) {
                    $errors[$name][] = 'Please enter a valid date.';
                }
            }

            $clean[$name] = $value;
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'values' => $clean,
        ];
    }
}
