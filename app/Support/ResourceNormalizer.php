<?php
/**
 * Shared resource normalization helpers to keep ACL, auth checks,
 * and navigation in agreement.
 */
namespace App\Support;

class ResourceNormalizer
{
    /**
     * Normalize a resource to a canonical form: lowercased, no leading slash,
     * no trailing .php, condensed slashes.
     */
    public static function base(string $resource): string
    {
        $resource = strtolower(trim($resource));
        if ($resource === '') {
            return '';
        }
        $resource = ltrim($resource, '/');
        if (str_ends_with($resource, '.php')) {
            $resource = substr($resource, 0, -4);
        }
        $resource = preg_replace('#/{2,}#', '/', $resource);
        return trim($resource);
    }

    /**
     * Produce variants for matching (canonical plus common alternates).
     *
     * @return string[]
     */
    public static function variants(string $resource): array
    {
        $base = self::base($resource);
        if ($base === '') {
            return [];
        }

        $variants = [$base];
        $variants[] = $base . '.php';

        $editCandidate = rtrim($base, '/');
        if (!str_ends_with($editCandidate, '/edit')) {
            $variants[] = $editCandidate . '/edit';
        }

        if (str_contains($base, '/')) {
            $variants[] = str_replace('/', '.', $base);
        }

        if (str_contains($base, '.')) {
            $variants[] = str_replace('.', '/', $base);
        }

        $additional = [];
        foreach ($variants as $variant) {
            if (str_contains($variant, '_')) {
                $additional[] = str_replace('_', '-', $variant);
            }
            if (str_contains($variant, '-')) {
                $additional[] = str_replace('-', '_', $variant);
            }
        }
        $variants = array_merge($variants, $additional);

        $variants = array_unique(array_filter(array_map('trim', $variants)));
        return array_values($variants);
    }
}
