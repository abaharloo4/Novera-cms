<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class CompilerService
{
    /** @var array<string, string> */
    private const array LOGICAL_CSS_MAP = [
        'padding' => 'padding',
        'padding_inline' => 'padding-inline',
        'padding_block' => 'padding-block',
        'margin_block' => 'margin-block',
        'background' => 'background-color',
        'color' => 'color',
        'font_size' => 'font-size',
        'text_align' => 'text-align',
        'border_radius' => 'border-radius',
        'gap' => 'gap',
    ];

    public function __construct(
        private readonly BlockRegistry $registry,
        private readonly DocumentSchemaValidator $validator,
    ) {}

    /**
     * @param  array<string, mixed>  $document
     * @return array{html: string, css: string, dynamic_slots: array<string, array<string, mixed>>, content_hash: string}
     */
    public function compile(array $document): array
    {
        $validated = $this->validator->validate($document, $this->registry);

        $desktopRules = [];
        $tabletRules = [];
        $mobileRules = [];
        $dynamicSlots = [];
        $htmlParts = [];

        /** @var list<array<string, mixed>> $sections */
        $sections = $validated['sections'];

        foreach ($sections as $section) {
            $htmlParts[] = $this->compileNode($section, $desktopRules, $tabletRules, $mobileRules, $dynamicSlots);
        }

        $html = implode("\n", $htmlParts);
        $baseRules = $this->baseBlockRules($html);
        $cssParts = array_merge($baseRules, $desktopRules);
        if ($tabletRules !== []) {
            $cssParts[] = "@media (max-width: 1024px) {\n".implode("\n", $tabletRules)."\n}";
        }
        if ($mobileRules !== []) {
            $cssParts[] = "@media (max-width: 767px) {\n".implode("\n", $mobileRules)."\n}";
        }

        $html = implode("\n", $htmlParts);
        $css = implode("\n", $cssParts);

        return [
            'html' => $html,
            'css' => $css,
            'dynamic_slots' => $dynamicSlots,
            'content_hash' => hash('sha256', $html."\n".$css),
        ];
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  list<string>  $desktopRules
     * @param  list<string>  $tabletRules
     * @param  list<string>  $mobileRules
     * @param  array<string, array<string, mixed>>  $dynamicSlots
     */
    private function compileNode(
        array $node,
        array &$desktopRules,
        array &$tabletRules,
        array &$mobileRules,
        array &$dynamicSlots,
    ): string {
        $id = is_string($node['id'] ?? null) ? $node['id'] : 'node';
        $type = is_string($node['type'] ?? null) ? $node['type'] : '';
        $class = 'nb-n-'.$id;

        /** @var array<string, mixed> $style */
        $style = is_array($node['style'] ?? null) ? $node['style'] : [];
        /** @var array<string, mixed> $settings */
        $settings = is_array($node['settings'] ?? null) ? $node['settings'] : [];

        $this->collectStyles($class, $type, $settings, $style, $desktopRules, $tabletRules, $mobileRules);

        $block = $this->registry->get($type);

        if ($block === null) {
            return sprintf('<div class="nb-placeholder %s" data-missing-block="%s"></div>', $class, e($type));
        }

        if ($block->isDynamic) {
            $dynamicSlots[$id] = [
                'type' => $type,
                'settings' => $settings,
                'bindings' => $node['bindings'] ?? [],
                'conditions' => $node['conditions'] ?? [],
                'class' => $class,
            ];

            return "<!-- @novera:slot:{$id} -->";
        }

        $childrenHtml = '';
        if (isset($node['children']) && is_array($node['children'])) {
            $parts = [];
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    /** @var array<string, mixed> $childArray */
                    $childArray = $child;
                    $parts[] = $this->compileNode($childArray, $desktopRules, $tabletRules, $mobileRules, $dynamicSlots);
                }
            }
            $childrenHtml = implode("\n", $parts);
        }

        return ($block->renderer)($settings, $childrenHtml, $class);
    }

    /**
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $style
     * @param  list<string>  $desktopRules
     * @param  list<string>  $tabletRules
     * @param  list<string>  $mobileRules
     */
    private function collectStyles(
        string $class,
        string $type,
        array $settings,
        array $style,
        array &$desktopRules,
        array &$tabletRules,
        array &$mobileRules,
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
            if (! isset(self::LOGICAL_CSS_MAP[$prop])) {
                continue;
            }

            $cssProp = self::LOGICAL_CSS_MAP[$prop];

            if (is_array($val) && isset($val['$token']) && is_string($val['$token'])) {
                $tokenName = str_replace('.', '-', preg_replace('/[^a-zA-Z0-9._-]/', '', $val['$token']) ?? '');
                $desktopDecls[] = "{$cssProp}: var(--nv-{$tokenName});";
            } elseif (is_array($val)) {
                if (isset($val['desktop'])) {
                    $desktopDecls[] = "{$cssProp}: ".$this->formatCssScalar($prop, $val['desktop']).';';
                }
                if (isset($val['tablet'])) {
                    $tabletDecls[] = "{$cssProp}: ".$this->formatCssScalar($prop, $val['tablet']).';';
                }
                if (isset($val['mobile'])) {
                    $mobileDecls[] = "{$cssProp}: ".$this->formatCssScalar($prop, $val['mobile']).';';
                }
            } else {
                $desktopDecls[] = "{$cssProp}: ".$this->formatCssScalar($prop, $val).';';
            }
        }

        if ($desktopDecls !== []) {
            $desktopRules[] = ".{$class} { ".implode(' ', $desktopDecls).' }';
        }

        if (is_array($style['hover'] ?? null)) {
            $hoverDecls = [];
            foreach ($style['hover'] as $prop => $val) {
                if (! is_string($prop) || ! isset(self::LOGICAL_CSS_MAP[$prop])) {
                    continue;
                }
                $cssProp = self::LOGICAL_CSS_MAP[$prop];
                $hoverDecls[] = "{$cssProp}: ".$this->formatCssScalar($prop, $val).';';
            }
            if ($hoverDecls !== []) {
                $desktopRules[] = ".{$class}:hover { ".implode(' ', $hoverDecls).' }';
            }
        }

        if ($tabletDecls !== []) {
            $tabletRules[] = "  .{$class} { ".implode(' ', $tabletDecls).' }';
        }
        if ($mobileDecls !== []) {
            $mobileRules[] = "  .{$class} { ".implode(' ', $mobileDecls).' }';
        }
    }

    /**
     * @return list<string>
     */
    private function baseBlockRules(string $html): array
    {
        $rules = [];
        if (str_contains($html, 'nb-video-el')) {
            $rules[] = '.nb-video-el { inline-size: 100%; border-radius: 8px; }';
        }
        if (str_contains($html, 'nb-icon ')) {
            $rules[] = '.nb-icon { display: inline-flex; align-items: center; justify-content: center; }';
        }
        if (str_contains($html, 'nb-icon-list')) {
            $rules[] = '.nb-icon-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 8px; }';
        }
        if (str_contains($html, 'nb-embed') || str_contains($html, 'nb-aparat')) {
            $rules[] = '.nb-embed iframe, .nb-aparat iframe { inline-size: 100%; aspect-ratio: 16 / 9; border: 0; border-radius: 8px; }';
        }

        return $rules;
    }

    private function formatCssScalar(string $prop, mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            return in_array($prop, ['padding', 'padding_inline', 'padding_block', 'margin_block', 'font_size', 'border_radius', 'gap'], true)
                ? "{$value}px"
                : (string) $value;
        }

        return ContentSanitizer::sanitizeCssValue(is_scalar($value) ? (string) $value : '');
    }
}
