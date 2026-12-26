<?php

declare(strict_types=1);

namespace App\Themes\Domain;

final class TemplateResolver
{
    /**
     * Deterministic resolution chain (D-02):
     * Page Override -> Site Customization / Builder Pro -> Child Theme -> Active Theme -> Core Fallback.
     *
     * @param  array{
     *     page_override?: string|null,
     *     site_template?: string|null,
     *     child_view?: string|null,
     *     theme_view?: string|null,
     *     core_fallback: string
     * }  $candidates
     */
    public static function resolve(array $candidates): string
    {
        foreach (['page_override', 'site_template', 'child_view', 'theme_view'] as $layer) {
            if (isset($candidates[$layer]) && $candidates[$layer] !== '') {
                return $candidates[$layer];
            }
        }

        return $candidates['core_fallback'];
    }
}
