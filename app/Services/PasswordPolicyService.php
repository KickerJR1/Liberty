<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Services
 * @brief    Service class for PasswordPolicyService.
 */
namespace App\Services;

use App\Services\SettingsService;

class PasswordPolicyService
{
    private SettingsService $settings;

    public function __construct(SettingsService $settings)
    {
        $this->settings = $settings;
    }

    public function getPolicy(): array
    {
        $policy = $this->settings->get('password_policy', []);
        return array_merge($this->defaults(), is_array($policy) ? $policy : []);
    }

    public function savePolicy(array $data): void
    {
        $policy = $this->sanitize($data);
        $this->settings->set('password_policy', $policy);
    }

    public function validate(string $password): array
    {
        $policy = $this->getPolicy();
        $errors = [];

        if (strlen($password) < $policy['min_length']) {
            $errors[] = "Password must be at least {$policy['min_length']} characters.";
        }

        if ($policy['uppercase'] > 0 && preg_match_all('/[A-Z]/', $password) < $policy['uppercase']) {
            $errors[] = "Password must contain at least {$policy['uppercase']} uppercase letter(s).";
        }

        if ($policy['lowercase'] > 0 && preg_match_all('/[a-z]/', $password) < $policy['lowercase']) {
            $errors[] = "Password must contain at least {$policy['lowercase']} lowercase letter(s).";
        }

        if ($policy['digits'] > 0 && preg_match_all('/[0-9]/', $password) < $policy['digits']) {
            $errors[] = "Password must contain at least {$policy['digits']} digit(s).";
        }

        if ($policy['special'] > 0 && preg_match_all('/[^A-Za-z0-9]/', $password) < $policy['special']) {
            $errors[] = "Password must contain at least {$policy['special']} special character(s).";
        }

        return $errors;
    }

    private function sanitize(array $data): array
    {
        $policy = $this->getPolicy();
        foreach (['uppercase','lowercase','digits','special','min_length'] as $key) {
            $value = isset($data[$key]) ? (int)$data[$key] : $policy[$key];
            $policy[$key] = max(0, $value);
        }
        if ($policy['min_length'] < 1) {
            $policy['min_length'] = 1;
        }
        return $policy;
    }

    private function defaults(): array
    {
        return [
            'uppercase' => 1,
            'lowercase' => 1,
            'digits' => 1,
            'special' => 0,
            'min_length' => 12,
        ];
    }
}
