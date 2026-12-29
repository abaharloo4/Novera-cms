<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class BuilderSettingsSchema
{
    /** @var list<string> */
    public const array ALLOWED_PAGE_LAYOUTS = ['default', 'canvas', 'full_width'];

    /**
     * Typed schema definitions for plugin-level settings (Filament admin panel).
     *
     * @return array<string, array<string, array<string, mixed>>>
     */
    public static function pluginSchema(): array
    {
        return [
            'general' => [
                'enabled_post_types' => ['type' => 'array', 'default' => ['page', 'post'], 'secret' => false],
                'disable_default_colors' => ['type' => 'bool', 'default' => false, 'secret' => false],
                'disable_default_fonts' => ['type' => 'bool', 'default' => false, 'secret' => false],
            ],
            'integrations' => [
                'captcha_site_key' => ['type' => 'string', 'default' => '', 'secret' => false],
                'captcha_secret_key' => ['type' => 'string', 'default' => '', 'secret' => true],
                'neshan_api_key' => ['type' => 'string', 'default' => '', 'secret' => true],
                'google_maps_key' => ['type' => 'string', 'default' => '', 'secret' => true],
            ],
            'advanced' => [
                'css_print_method' => ['type' => 'select', 'default' => 'file', 'options' => ['file', 'internal'], 'secret' => false],
                'font_display' => ['type' => 'select', 'default' => 'swap', 'options' => ['swap', 'optional', 'fallback'], 'secret' => false],
            ],
            'performance' => [
                'element_cache_enabled' => ['type' => 'bool', 'default' => true, 'secret' => false],
                'element_cache_ttl' => ['type' => 'int', 'default' => 3600, 'secret' => false],
                'lazy_bg_images' => ['type' => 'bool', 'default' => true, 'secret' => false],
                'lcp_priority' => ['type' => 'bool', 'default' => true, 'secret' => false],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function siteDefaults(): array
    {
        return [
            'tokens' => [
                'primary' => '#6658E8',
                'secondary' => '#252C3A',
                'accent' => '#C7F36B',
                'bg' => '#F4F6FA',
                'surface' => '#FFFFFF',
                'text' => '#111521',
                'muted' => '#8792A5',
                'border' => '#D5DCE6',
            ],
            'fonts' => [
                'fa' => 'Post',
                'en' => 'Space Grotesk',
                'mono' => 'IBM Plex Mono',
                'base_size' => 16,
                'line_height' => 1.7,
            ],
            'typography' => [
                'link_color' => '#6658E8',
            ],
            'buttons' => [
                'radius' => 8,
                'pad_x' => 20,
                'pad_y' => 10,
            ],
            'layout' => [
                'container_width' => 1280,
                'widget_gap' => 24,
                'btn_radius' => 8,
            ],
            'breakpoints' => [
                'tablet' => 1024,
                'mobile' => 767,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function pageDefaults(): array
    {
        return [
            'layout' => 'default',
            'hide_title' => false,
            'title_override' => '',
        ];
    }

    /**
     * Sanitize and normalize site-level Design System metadata safely.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public static function normalizeSiteMeta(array $meta): array
    {
        $defaults = self::siteDefaults();
        $out = $meta;

        $tokens = [];
        if (is_array($meta['tokens'] ?? null)) {
            foreach ($meta['tokens'] as $key => $val) {
                if (! is_string($key) || preg_match('/^[a-z0-9_\-]+$/i', $key) !== 1 || ! is_scalar($val)) {
                    continue;
                }
                $safe = ContentSanitizer::sanitizeCssValue((string) $val);
                if ($safe !== '') {
                    $tokens[$key] = $safe;
                }
            }
        }
        $out['tokens'] = $tokens !== [] ? $tokens : $defaults['tokens'];

        $bp = is_array($meta['breakpoints'] ?? null) ? $meta['breakpoints'] : [];
        $tablet = is_numeric($bp['tablet'] ?? null) ? max(480, min(1440, (int) $bp['tablet'])) : 1024;
        $mobile = is_numeric($bp['mobile'] ?? null) ? max(320, min($tablet - 1, (int) $bp['mobile'])) : 767;
        $out['breakpoints'] = ['tablet' => $tablet, 'mobile' => $mobile];

        $pageSettings = is_array($meta['page_settings'] ?? null) ? $meta['page_settings'] : [];
        $layout = is_string($pageSettings['layout'] ?? null) && in_array($pageSettings['layout'], self::ALLOWED_PAGE_LAYOUTS, true)
            ? $pageSettings['layout']
            : 'default';
        $out['page_settings'] = [
            'layout' => $layout,
            'hide_title' => (bool) ($pageSettings['hide_title'] ?? false),
            'title_override' => is_string($pageSettings['title_override'] ?? null) ? trim($pageSettings['title_override']) : '',
        ];

        return $out;
    }
}
