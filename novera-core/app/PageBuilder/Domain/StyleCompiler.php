<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class StyleCompiler
{
    /** @var array<string, string> */
    private const array LOGICAL_CSS_MAP = [
        'display' => 'display',
        'flex_direction' => 'flex-direction',
        'flex_wrap' => 'flex-wrap',
        'justify_content' => 'justify-content',
        'align_items' => 'align-items',
        'align_content' => 'align-content',
        'align_self' => 'align-self',
        'flex_grow' => 'flex-grow',
        'flex_shrink' => 'flex-shrink',
        'order' => 'order',
        'grid_template_columns' => 'grid-template-columns',
        'grid_template_rows' => 'grid-template-rows',
        'grid_column' => 'grid-column',
        'grid_row' => 'grid-row',
        'gap' => 'gap',
        'row_gap' => 'row-gap',
        'column_gap' => 'column-gap',
        'inline_size' => 'inline-size',
        'max_inline_size' => 'max-inline-size',
        'min_block_size' => 'min-block-size',
        'overflow' => 'overflow',
        'padding' => 'padding',
        'padding_inline' => 'padding-inline',
        'padding_inline_start' => 'padding-inline-start',
        'padding_inline_end' => 'padding-inline-end',
        'padding_block' => 'padding-block',
        'padding_block_start' => 'padding-block-start',
        'padding_block_end' => 'padding-block-end',
        'margin_inline' => 'margin-inline',
        'margin_inline_start' => 'margin-inline-start',
        'margin_inline_end' => 'margin-inline-end',
        'margin_block' => 'margin-block',
        'margin_block_start' => 'margin-block-start',
        'margin_block_end' => 'margin-block-end',
        'background' => 'background-color',
        'background_size' => 'background-size',
        'background_position' => 'background-position',
        'background_repeat' => 'background-repeat',
        'color' => 'color',
        'font_family' => 'font-family',
        'font_size' => 'font-size',
        'font_weight' => 'font-weight',
        'line_height' => 'line-height',
        'text_align' => 'text-align',
        'text_decoration' => 'text-decoration',
        'border_width' => 'border-width',
        'border_style' => 'border-style',
        'border_color' => 'border-color',
        'border_radius' => 'border-radius',
        'box_shadow' => 'box-shadow',
        'opacity' => 'opacity',
        'transition' => 'transition',
        'transform' => 'transform',
        'z_index' => 'z-index',
        'position' => 'position',
    ];

    /** @var list<string> */
    private const array PIXEL_PROPS = [
        'padding',
        'padding_inline',
        'padding_inline_start',
        'padding_inline_end',
        'padding_block',
        'padding_block_start',
        'padding_block_end',
        'margin_inline',
        'margin_inline_start',
        'margin_inline_end',
        'margin_block',
        'margin_block_start',
        'margin_block_end',
        'font_size',
        'border_radius',
        'border_width',
        'gap',
        'row_gap',
        'column_gap',
        'inline_size',
        'max_inline_size',
        'min_block_size',
    ];

    /** @var list<string> */
    private const array ALLOWED_POSITIONS = ['static', 'relative', 'sticky'];

    /** @var list<string> */
    private const array ALLOWED_FONT_FAMILIES = [
        'Estedad',
        'Vazirmatn',
        'Space Grotesk',
        'Inter',
        'IBM Plex Mono',
        'system-ui',
        'sans-serif',
        'monospace',
    ];

    /**
     * Compile document-level global design tokens, fonts, and layout settings into a safe :root rule.
     *
     * @param  array<string, mixed>  $docMeta
     */
    public function compileRootTokens(array $docMeta): string
    {
        $decls = [];

        if (is_array($docMeta['tokens'] ?? null)) {
            foreach ($docMeta['tokens'] as $key => $val) {
                if (! is_string($key) || preg_match('/^[a-z0-9_\-]+$/i', $key) !== 1) {
                    continue;
                }
                if (! is_scalar($val)) {
                    continue;
                }
                $safeVal = ContentSanitizer::sanitizeCssValue((string) $val);
                if ($safeVal !== '') {
                    $decls[] = "--nv-color-{$key}: {$safeVal};";
                }
            }
        }

        if (is_array($docMeta['fonts'] ?? null)) {
            $fonts = $docMeta['fonts'];
            foreach (['fa' => '--nv-font-fa', 'en' => '--nv-font-en', 'mono' => '--nv-font-mono'] as $field => $varName) {
                if (is_string($fonts[$field] ?? null) && in_array(trim($fonts[$field]), self::ALLOWED_FONT_FAMILIES, true)) {
                    $decls[] = "{$varName}: ".trim($fonts[$field]).';';
                }
            }
            if (is_numeric($fonts['base_size'] ?? null)) {
                $size = max(12, min(28, (int) $fonts['base_size']));
                $decls[] = "--nv-text-base: {$size}px;";
            }
            if (is_scalar($fonts['line_height'] ?? null) && is_numeric($fonts['line_height'])) {
                $lh = max(1.2, min(2.6, (float) $fonts['line_height']));
                $decls[] = "--nv-line-height-base: {$lh};";
            }
        }

        if (is_array($docMeta['layout'] ?? null)) {
            $layout = $docMeta['layout'];
            if (is_numeric($layout['container_width'] ?? null)) {
                $width = max(640, min(1920, (int) $layout['container_width']));
                $decls[] = "--nv-container-width: {$width}px;";
            }
            if (is_numeric($layout['btn_radius'] ?? null)) {
                $radius = max(0, min(48, (int) $layout['btn_radius']));
                $decls[] = "--nv-btn-radius: {$radius}px;";
            }
        }

        return $decls !== [] ? ':root { '.implode(' ', $decls).' }' : '';
    }

    /** @var array<string, string> */
    private const array PSEUDO_STATE_MAP = [
        'hover' => ':hover',
        'active' => ':active',
        'focus' => ':focus-visible',
    ];

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $style
     * @param  array<string, mixed>  $meta
     * @param  list<string>  $desktopRules
     * @param  list<string>  $tabletRules
     * @param  list<string>  $mobileRules
     */
    public function collect(
        string $class,
        string $type,
        array $settings,
        array $style,
        array $meta,
        array &$desktopRules,
        array &$tabletRules,
        array &$mobileRules,
        bool $allowCustomCss = false,
    ): void {
        $desktopDecls = [];
        $tabletDecls = [];
        $mobileDecls = [];

        if ($type === 'container') {
            $layout = ($settings['layout'] ?? 'flex') === 'grid' ? 'grid' : 'flex';
            $desktopDecls[] = "display: {$layout};";

            if ($layout === 'grid' && isset($settings['columns'])) {
                $cols = $settings['columns'];
                if (is_array($cols)) {
                    if (is_numeric($cols['desktop'] ?? null)) {
                        $desktopDecls[] = 'grid-template-columns: repeat('.max(1, (int) $cols['desktop']).', minmax(0, 1fr));';
                    }
                    if (is_numeric($cols['tablet'] ?? null)) {
                        $tabletDecls[] = 'grid-template-columns: repeat('.max(1, (int) $cols['tablet']).', minmax(0, 1fr));';
                    }
                    if (is_numeric($cols['mobile'] ?? null)) {
                        $mobileDecls[] = 'grid-template-columns: repeat('.max(1, (int) $cols['mobile']).', minmax(0, 1fr));';
                    }
                } elseif (is_numeric($cols)) {
                    $desktopDecls[] = 'grid-template-columns: repeat('.max(1, (int) $cols).', minmax(0, 1fr));';
                }
            }

            if (is_numeric($settings['gap'] ?? null)) {
                $desktopDecls[] = 'gap: '.max(0, (int) $settings['gap']).'px;';
            }
        }

        if ($type === 'spacer') {
            $height = is_numeric($settings['height'] ?? null) ? max(0, (int) $settings['height']) : 32;
            $desktopDecls[] = "block-size: {$height}px;";
        }

        if ($type === 'icon') {
            $size = is_numeric($settings['size'] ?? null) ? max(12, min(128, (int) $settings['size'])) : 28;
            $desktopDecls[] = "font-size: {$size}px;";
        }

        foreach ($style as $prop => $val) {
            if (isset(self::PSEUDO_STATE_MAP[$prop])) {
                continue;
            }

            if ($prop === 'background_gradient') {
                $this->pushResponsiveGradient($val, $desktopDecls, $tabletDecls, $mobileDecls);

                continue;
            }

            if ($prop === 'background_image') {
                $this->pushResponsiveBgImage($val, $desktopDecls, $tabletDecls, $mobileDecls);

                continue;
            }

            if (! isset(self::LOGICAL_CSS_MAP[$prop])) {
                continue;
            }

            $cssProp = self::LOGICAL_CSS_MAP[$prop];

            if (is_array($val) && isset($val['$token']) && is_string($val['$token'])) {
                $tokenName = str_replace('.', '-', preg_replace('/[^a-zA-Z0-9._-]/', '', $val['$token']) ?? '');
                $desktopDecls[] = "{$cssProp}: var(--nv-{$tokenName});";
            } elseif (is_array($val)) {
                if (isset($val['desktop'])) {
                    $this->appendDecl($desktopDecls, $prop, $cssProp, $val['desktop']);
                }
                if (isset($val['tablet'])) {
                    $this->appendDecl($tabletDecls, $prop, $cssProp, $val['tablet']);
                }
                if (isset($val['mobile'])) {
                    $this->appendDecl($mobileDecls, $prop, $cssProp, $val['mobile']);
                }
            } else {
                $this->appendDecl($desktopDecls, $prop, $cssProp, $val);
            }
        }

        if ($desktopDecls !== []) {
            $desktopRules[] = ".{$class} { ".implode(' ', $desktopDecls).' }';
        }

        foreach (self::PSEUDO_STATE_MAP as $stateKey => $selectorSuffix) {
            if (! is_array($style[$stateKey] ?? null)) {
                continue;
            }

            $stateDecls = [];
            foreach ($style[$stateKey] as $prop => $val) {
                if (! is_string($prop) || ! isset(self::LOGICAL_CSS_MAP[$prop])) {
                    continue;
                }
                $this->appendDecl($stateDecls, $prop, self::LOGICAL_CSS_MAP[$prop], $val);
            }

            if ($stateDecls !== []) {
                $desktopRules[] = ".{$class}{$selectorSuffix} { ".implode(' ', $stateDecls).' }';
            }
        }

        if ($tabletDecls !== []) {
            $tabletRules[] = "  .{$class} { ".implode(' ', $tabletDecls).' }';
        }
        if ($mobileDecls !== []) {
            $mobileRules[] = "  .{$class} { ".implode(' ', $mobileDecls).' }';
        }

        if ($allowCustomCss && is_string($meta['custom_css'] ?? null) && trim($meta['custom_css']) !== '') {
            $scoped = $this->sanitizeScopedCustomCss($meta['custom_css'], ".{$class}");
            if ($scoped !== '') {
                $desktopRules[] = $scoped;
            }
        }
    }

    /**
     * @param  list<string>  $decls
     */
    private function appendDecl(array &$decls, string $prop, string $cssProp, mixed $raw): void
    {
        $formatted = $this->formatCssValue($prop, $raw);
        if ($formatted === '') {
            return;
        }

        $decls[] = "{$cssProp}: {$formatted};";
    }

    /**
     * @param  list<string>  $desktopDecls
     * @param  list<string>  $tabletDecls
     * @param  list<string>  $mobileDecls
     */
    private function pushResponsiveGradient(mixed $val, array &$desktopDecls, array &$tabletDecls, array &$mobileDecls): void
    {
        if (is_array($val)) {
            if (is_string($val['desktop'] ?? null) && ($g = $this->sanitizeGradient($val['desktop'])) !== '') {
                $desktopDecls[] = "background-image: {$g};";
            }
            if (is_string($val['tablet'] ?? null) && ($g = $this->sanitizeGradient($val['tablet'])) !== '') {
                $tabletDecls[] = "background-image: {$g};";
            }
            if (is_string($val['mobile'] ?? null) && ($g = $this->sanitizeGradient($val['mobile'])) !== '') {
                $mobileDecls[] = "background-image: {$g};";
            }

            return;
        }

        if (is_string($val) && ($g = $this->sanitizeGradient($val)) !== '') {
            $desktopDecls[] = "background-image: {$g};";
        }
    }

    /**
     * @param  list<string>  $desktopDecls
     * @param  list<string>  $tabletDecls
     * @param  list<string>  $mobileDecls
     */
    private function pushResponsiveBgImage(mixed $val, array &$desktopDecls, array &$tabletDecls, array &$mobileDecls): void
    {
        if (is_array($val)) {
            if (is_string($val['desktop'] ?? null) && ($u = $this->sanitizeBgImageUrl($val['desktop'])) !== '') {
                $desktopDecls[] = "background-image: url('{$u}');";
            }
            if (is_string($val['tablet'] ?? null) && ($u = $this->sanitizeBgImageUrl($val['tablet'])) !== '') {
                $tabletDecls[] = "background-image: url('{$u}');";
            }
            if (is_string($val['mobile'] ?? null) && ($u = $this->sanitizeBgImageUrl($val['mobile'])) !== '') {
                $mobileDecls[] = "background-image: url('{$u}');";
            }

            return;
        }

        if (is_string($val) && ($u = $this->sanitizeBgImageUrl($val)) !== '') {
            $desktopDecls[] = "background-image: url('{$u}');";
        }
    }

    private function formatCssValue(string $prop, mixed $value): string
    {
        if ($prop === 'position') {
            $pos = is_scalar($value) ? strtolower(trim((string) $value)) : '';

            return in_array($pos, self::ALLOWED_POSITIONS, true) ? $pos : '';
        }

        if ($prop === 'font_family') {
            $font = is_scalar($value) ? trim((string) $value) : '';

            return in_array($font, self::ALLOWED_FONT_FAMILIES, true) ? $font : '';
        }

        if (is_int($value) || is_float($value)) {
            return in_array($prop, self::PIXEL_PROPS, true)
                ? "{$value}px"
                : (string) $value;
        }

        return ContentSanitizer::sanitizeCssValue(is_scalar($value) ? (string) $value : '');
    }

    private function sanitizeGradient(string $raw): string
    {
        $trimmed = trim($raw);
        if (preg_match('/^(linear|radial|conic)-gradient\(/i', $trimmed) !== 1) {
            return '';
        }

        return ContentSanitizer::sanitizeCssValue($trimmed);
    }

    private function sanitizeBgImageUrl(string $raw): string
    {
        $safe = ContentSanitizer::sanitizeUrl($raw);
        if ($safe === '' || $safe === '#') {
            return '';
        }

        return str_replace(["'", '"', '(', ')', "\n", "\r", '\\'], '', $safe);
    }

    private function sanitizeScopedCustomCss(string $raw, string $scopeClass): string
    {
        $cleaned = str_ireplace(['</style', '<style', '<script', '</script'], '', $raw);
        $cleaned = (string) preg_replace('/@import[^;]*;?/i', '', $cleaned);
        $cleaned = (string) preg_replace('/(expression\s*\([^)]*\)|javascript:[^\s;}]*|vbscript:[^\s;}]*|url\s*\([^)]*\))/i', '', $cleaned);
        $cleaned = preg_replace('/\bselector\b/', $scopeClass, $cleaned) ?? '';

        return trim($cleaned);
    }
}
