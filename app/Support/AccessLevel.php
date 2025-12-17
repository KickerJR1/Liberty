<?php
/**
 * This file is part of the Liberty Baptist application.
 *
 * This code was generated with the help and grace of God.
 *
 * @package  App\\Support
 * @brief    Support utility for AccessLevel.
 */
namespace App\Support;

class AccessLevel
{
    public const NONE = 0;
    public const SUBMIT = 1;   // 0001
    public const READ = 2;     // 0010
    public const MODIFY = 4;   // 0100
    public const DELETE = 8;   // 1000

    public const FULL = self::SUBMIT | self::READ | self::MODIFY | self::DELETE;

    /**
     * Default access options list for selectors.
     *
     * @return array<int,array<string,int|string>>
     */
    public static function options(): array
    {
        return [
            ['value' => self::NONE, 'label' => 'No Access'],
            ['value' => self::SUBMIT, 'label' => self::flags()[self::SUBMIT]],
            ['value' => self::READ, 'label' => self::flags()[self::READ]],
            ['value' => self::MODIFY, 'label' => self::flags()[self::MODIFY]],
            ['value' => self::DELETE, 'label' => self::flags()[self::DELETE]],
            ['value' => self::FULL, 'label' => 'Full Access'],
        ];
    }

    public static function flags(): array
    {
        return [
            self::SUBMIT => 'Submit requests',
            self::READ => 'Read Only',
            self::MODIFY => 'Modify',
            self::DELETE => 'Delete',
        ];
    }

    public static function label(int $mask): string
    {
        if ($mask === self::NONE) {
            return 'No Access';
        }
        $labels = self::labelsFor($mask);
        return implode(', ', $labels);
    }

    public static function labelsFor(int $mask): array
    {
        if ($mask === self::NONE) {
            return ['No Access'];
        }
        $labels = [];
        foreach (self::flags() as $flag => $label) {
            if ($mask & $flag) {
                $labels[] = $label;
            }
        }
        return $labels ?: ['No Access'];
    }

    public static function normalize(int $mask): int
    {
        if ($mask <= 0) {
            return self::NONE;
        }
        $mask = $mask & self::FULL;
        return self::applyImplied($mask);
    }

    private static function applyImplied(int $mask): int
    {
        // Modify/Delete both imply readable access.
        if ($mask & (self::MODIFY | self::DELETE)) {
            $mask |= self::READ;
        }
        return $mask;
    }

    public static function combine(array $masks): int
    {
        $result = self::NONE;
        foreach ($masks as $mask) {
            $result |= (int)$mask;
        }
        return self::normalize($result);
    }

    public static function has(int $mask, int $flag): bool
    {
        if ($flag === self::NONE) {
            return $mask === self::NONE;
        }
        return (self::normalize($mask) & $flag) === $flag;
    }
}
