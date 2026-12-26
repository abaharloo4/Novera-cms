<?php

declare(strict_types=1);

namespace App\Themes\Domain;

final class TokenResolver
{
    /**
     * Merge base theme tokens, child theme tokens, and site customization overrides.
     *
     * @param  array<string, string>  $themeDefaults
     * @param  array<string, string>  $childOverrides
     * @param  array<string, string>  $siteOverrides
     * @return array<string, string>
     */
    public static function merge(
        array $themeDefaults,
        array $childOverrides = [],
        array $siteOverrides = [],
    ): array {
        return array_merge($themeDefaults, $childOverrides, $siteOverrides);
    }

    /**
     * Compile flat token map (e.g. "color.primary" => "#0f766e") into scoped CSS custom properties.
     *
     * @param  array<string, string>  $tokens
     */
    public static function toCssVariables(array $tokens, string $selector = ':root'): string
    {
        $lines = [];

        foreach ($tokens as $key => $value) {
            $cssName = '--nv-'.str_replace('.', '-', preg_replace('/[^a-zA-Z0-9._-]/', '', $key) ?? '');
            $safeValue = str_replace([';', '{', '}', '<', '>', '\\', "\n", "\r"], '', $value);
            $safeValue = (string) preg_replace('/(url\s*\(|expression\s*\(|@import)/i', '', $safeValue);
            $lines[] = "  {$cssName}: ".trim($safeValue).';';
        }

        return "{$selector} {\n".implode("\n", $lines)."\n}";
    }
}
