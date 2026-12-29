<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use InvalidArgumentException;
use JsonException;

final class ElementorJsonImporter
{
    public const int MAX_BYTES = DocumentSchemaValidator::MAX_BYTES;

    public const int MAX_DEPTH = DocumentSchemaValidator::MAX_DEPTH;

    public const int MAX_NODES = DocumentSchemaValidator::MAX_NODES;

    /** @var array<string, string> */
    private const array DYNAMIC_TAG_MAP = [
        'post-title' => 'post.title',
        'post-excerpt' => 'post.excerpt',
        'post-url' => 'post.url',
        'site-title' => 'site.name',
        'site-url' => 'site.url',
        'archive-title' => 'archive.title',
        'author-name' => 'author.name',
    ];

    /** @var array<string, array<string, string>> */
    private const array WIDGET_FIELD_MAP = [
        'heading' => ['title' => 'text', 'header_size' => 'level'],
        'rich_text' => ['editor' => 'html'],
        'button' => ['text' => 'label'],
    ];

    /** @var array<string, string> */
    private array $elementorTypeMap = [];

    public function __construct(
        private readonly BlockRegistry $registry,
    ) {
        foreach ($this->registry->allWidgets() as $widget) {
            if ($widget->elementorType !== null && ! isset($this->elementorTypeMap[$widget->elementorType])) {
                $this->elementorTypeMap[$widget->elementorType] = $widget->type;
            }
        }
    }

    public static function assertSafeZipEntryName(string $entryName): void
    {
        if (
            $entryName === ''
            || str_contains($entryName, "\0")
            || str_starts_with($entryName, '/')
            || str_starts_with($entryName, '\\')
            || preg_match('/^[a-zA-Z]:/', $entryName) === 1
            || str_contains($entryName, '../')
            || str_contains($entryName, '..\\')
            || $entryName === '..'
        ) {
            throw new InvalidArgumentException("Unsafe zip entry path [{$entryName}].");
        }
    }

    /**
     * Convert an Elementor JSON string or decoded array into a Novera v3 document + report.
     *
     * @param  string|array<string, mixed>  $input
     * @return array{
     *     document: array<string, mixed>,
     *     report: array{converted: int, partial: int, unsupported: int, warnings: list<string>, items: list<array<string, mixed>>}
     * }
     */
    public function convert(string|array $input, string $sourceDir = 'rtl', bool $allowCustomCss = false): array
    {
        if (is_string($input)) {
            if (strlen($input) > self::MAX_BYTES) {
                throw new InvalidArgumentException('Elementor JSON exceeds maximum allowed size of 2MB.');
            }
            try {
                $decoded = json_decode($input, true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw new InvalidArgumentException('Invalid Elementor JSON: '.$e->getMessage(), 0, $e);
            }
            if (! is_array($decoded)) {
                throw new InvalidArgumentException('Elementor JSON root must be an object.');
            }
            /** @var array<string, mixed> $payload */
            $payload = $decoded;
        } else {
            $encoded = json_encode($input, JSON_THROW_ON_ERROR);
            if (strlen($encoded) > self::MAX_BYTES) {
                throw new InvalidArgumentException('Elementor JSON exceeds maximum allowed size of 2MB.');
            }
            $payload = $input;
        }

        $dir = strtolower($sourceDir) === 'ltr' ? 'ltr' : 'rtl';
        $content = is_array($payload['content'] ?? null) ? $payload['content'] : [];
        if ($content === [] && isset($payload['elements']) && is_array($payload['elements'])) {
            $content = $payload['elements'];
        }

        $report = [
            'converted' => 0,
            'partial' => 0,
            'unsupported' => 0,
            'warnings' => [],
            'items' => [],
        ];

        $nodeCount = 0;
        $sections = [];
        foreach ($content as $el) {
            if (is_array($el)) {
                /** @var array<string, mixed> $elMap */
                $elMap = $el;
                $sections[] = $this->convertElement($elMap, 1, $nodeCount, $dir, $allowCustomCss, $report);
            }
        }

        $rawPageSettings = is_array($payload['page_settings'] ?? null) ? $payload['page_settings'] : [];

        return [
            'document' => [
                'schema_version' => DocumentMigrator::CURRENT_VERSION,
                'type' => is_string($payload['type'] ?? null) && $payload['type'] !== '' ? $payload['type'] : 'page',
                'meta' => [
                    'imported_from' => 'elementor',
                    'source_dir' => $dir,
                    'source_version' => is_scalar($payload['version'] ?? null) ? (string) $payload['version'] : '',
                    'page_settings' => [
                        'title_override' => is_string($payload['title'] ?? null) ? $payload['title'] : '',
                        'hide_title' => ($rawPageSettings['hide_title'] ?? '') === 'yes',
                    ],
                ],
                'sections' => $sections,
            ],
            'report' => $report,
        ];
    }

    /**
     * @param  array<string, mixed>  $element
     * @param  array{converted: int, partial: int, unsupported: int, warnings: list<string>, items: list<array<string, mixed>>}  $report
     * @return array<string, mixed>
     */
    private function convertElement(
        array $element,
        int $depth,
        int &$nodeCount,
        string $sourceDir,
        bool $allowCustomCss,
        array &$report,
    ): array {
        if ($depth > self::MAX_DEPTH) {
            throw new InvalidArgumentException('Elementor document exceeds maximum nesting depth of '.self::MAX_DEPTH.'.');
        }

        $nodeCount++;
        if ($nodeCount > self::MAX_NODES) {
            throw new InvalidArgumentException('Elementor document exceeds maximum node count of '.self::MAX_NODES.'.');
        }

        $rawId = is_string($element['id'] ?? null) && $element['id'] !== '' ? $element['id'] : 'el'.$nodeCount;
        $id = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $rawId) ?: 'el'.$nodeCount;
        $elType = is_string($element['elType'] ?? null) ? strtolower($element['elType']) : '';
        $widgetType = is_string($element['widgetType'] ?? null) ? trim($element['widgetType']) : '';
        // Empty Elementor settings may arrive as [] instead of {}.
        $rawSettings = is_array($element['settings'] ?? null) ? $element['settings'] : [];
        $elements = is_array($element['elements'] ?? null) ? $element['elements'] : [];

        $children = [];
        foreach ($elements as $child) {
            if (is_array($child)) {
                /** @var array<string, mixed> $childMap */
                $childMap = $child;
                $children[] = $this->convertElement($childMap, $depth + 1, $nodeCount, $sourceDir, $allowCustomCss, $report);
            }
        }

        $noveraType = 'unsupported';
        $settings = [];
        $style = [];
        $bindings = [];
        $meta = [];

        if ($elType === 'section') {
            $noveraType = 'container';
            $settings['layout'] = 'flex';
            $settings['direction'] = 'row';
            $settings['wrap'] = true;
            $report['converted']++;
            $report['items'][] = ['id' => $id, 'source' => 'section', 'target' => 'container', 'status' => 'converted'];
        } elseif ($elType === 'column') {
            $noveraType = 'container';
            $settings['layout'] = 'flex';
            $settings['direction'] = 'column';
            if (is_numeric($rawSettings['_column_size'] ?? null)) {
                $pct = max(1, min(100, (float) $rawSettings['_column_size']));
                $style['inline_size'] = ['size' => $pct, 'unit' => '%'];
            }
            $report['converted']++;
            $report['items'][] = ['id' => $id, 'source' => 'column', 'target' => 'container', 'status' => 'converted'];
        } elseif ($elType === 'container') {
            $noveraType = ($rawSettings['container_type'] ?? '') === 'grid' ? 'grid' : 'container';
            $settings['layout'] = $noveraType === 'grid' ? 'grid' : 'flex';
            $report['converted']++;
            $report['items'][] = ['id' => $id, 'source' => 'container', 'target' => $noveraType, 'status' => 'converted'];
        } elseif ($elType === 'widget' && $widgetType !== '') {
            $mappedType = $this->elementorTypeMap[$widgetType] ?? null;
            if ($mappedType !== null) {
                $noveraType = $mappedType;
                $settings = $this->mapWidgetSettings($mappedType, $rawSettings);
                $report['converted']++;
                $report['items'][] = ['id' => $id, 'source' => $widgetType, 'target' => $mappedType, 'status' => 'converted'];
            } else {
                $noveraType = 'unsupported';
                $meta['original_elementor'] = $element;
                $report['unsupported']++;
                $report['warnings'][] = "ویجت ناشناخته [{$widgetType}] به‌صورت unsupported نگه داشته شد.";
                $report['items'][] = ['id' => $id, 'source' => $widgetType, 'target' => 'unsupported', 'status' => 'unsupported'];
            }
        } else {
            $noveraType = 'unsupported';
            $meta['original_elementor'] = $element;
            $report['unsupported']++;
            $report['warnings'][] = "عنصر ناشناخته [{$elType}] به‌صورت unsupported نگه داشته شد.";
            $report['items'][] = ['id' => $id, 'source' => $elType, 'target' => 'unsupported', 'status' => 'unsupported'];
        }

        $this->mapBoxAndResponsiveStyles($rawSettings, $style, $sourceDir);
        $this->mapGlobalsAndDynamic($rawSettings, $style, $bindings, $id, $report);

        if ($allowCustomCss && is_string($rawSettings['custom_css'] ?? null) && trim($rawSettings['custom_css']) !== '') {
            $meta['custom_css'] = $this->sanitizeCustomCss($rawSettings['custom_css']);
        }

        return [
            'id' => $id,
            'type' => $noveraType,
            'schema_version' => 1,
            'label' => '',
            'locked' => false,
            'hidden' => false,
            'settings' => $settings,
            'style' => $style,
            'classes' => [],
            'visibility' => ['desktop' => true, 'tablet' => true, 'mobile' => true],
            'motion' => [],
            'meta' => $meta,
            'bindings' => $bindings,
            'conditions' => [],
            'children' => $children,
        ];
    }

    /**
     * @param  array<string, mixed>  $rawSettings
     * @return array<string, mixed>
     */
    private function mapWidgetSettings(string $noveraType, array $rawSettings): array
    {
        $settings = [];
        $fieldMap = self::WIDGET_FIELD_MAP[$noveraType] ?? [];

        foreach ($rawSettings as $key => $val) {
            if (! is_string($key) || str_starts_with($key, '_') || str_ends_with($key, '_tablet') || str_ends_with($key, '_mobile') || str_ends_with($key, '_hover')) {
                continue;
            }
            $targetKey = $fieldMap[$key] ?? $key;

            if ($targetKey === 'html' && is_string($val)) {
                $settings[$targetKey] = ContentSanitizer::sanitizeHtml($val);
            } elseif ($noveraType === 'image' && $key === 'image' && is_array($val)) {
                $settings['src'] = ContentSanitizer::sanitizeUrl(is_scalar($val['url'] ?? null) ? (string) $val['url'] : '');
                if (is_string($val['alt'] ?? null)) {
                    $settings['alt'] = $val['alt'];
                }
            } elseif ($key === 'link' && is_array($val)) {
                $settings['url'] = ContentSanitizer::sanitizeUrl(is_scalar($val['url'] ?? null) ? (string) $val['url'] : '');
            } elseif ($targetKey === 'url' && is_string($val)) {
                $settings[$targetKey] = ContentSanitizer::sanitizeUrl($val);
            } else {
                $settings[$targetKey] = $val;
            }
        }

        if ($noveraType === 'heading' && isset($settings['level']) && is_string($settings['level'])) {
            $settings['level'] = ltrim(strtolower($settings['level']), 'h');
        }

        return $settings;
    }

    /**
     * @param  array<string, mixed>  $rawSettings
     * @param  array<string, mixed>  $style
     */
    private function mapBoxAndResponsiveStyles(array $rawSettings, array &$style, string $sourceDir): void
    {
        foreach (['padding', 'margin'] as $boxProp) {
            if (isset($rawSettings[$boxProp]) && is_array($rawSettings[$boxProp])) {
                $style[$boxProp] = $this->toLogicalBox($rawSettings[$boxProp], $sourceDir);
            }
        }

        foreach (['color', 'background', 'font_size', 'gap', 'text_align'] as $prop) {
            $hasDesktop = array_key_exists($prop, $rawSettings);
            $hasTablet = array_key_exists("{$prop}_tablet", $rawSettings);
            $hasMobile = array_key_exists("{$prop}_mobile", $rawSettings);

            if ($hasTablet || $hasMobile) {
                $resp = [];
                if ($hasDesktop) {
                    $resp['desktop'] = $rawSettings[$prop];
                }
                if ($hasTablet) {
                    $resp['tablet'] = $rawSettings["{$prop}_tablet"];
                }
                if ($hasMobile) {
                    $resp['mobile'] = $rawSettings["{$prop}_mobile"];
                }
                $style[$prop] = $resp;
            } elseif ($hasDesktop) {
                $style[$prop] = $rawSettings[$prop];
            }

            if (array_key_exists("{$prop}_hover", $rawSettings)) {
                if (! isset($style['hover']) || ! is_array($style['hover'])) {
                    $style['hover'] = [];
                }
                $style['hover'][$prop] = $rawSettings["{$prop}_hover"];
            }
        }
    }

    /**
     * @param  array<string, mixed>  $rawBox
     * @return array<string, mixed>
     */
    private function toLogicalBox(array $rawBox, string $sourceDir): array
    {
        $unit = is_string($rawBox['unit'] ?? null) ? strtolower($rawBox['unit']) : 'px';
        $inlineStart = $sourceDir === 'ltr' ? ($rawBox['left'] ?? '') : ($rawBox['right'] ?? '');
        $inlineEnd = $sourceDir === 'ltr' ? ($rawBox['right'] ?? '') : ($rawBox['left'] ?? '');

        return [
            'block_start' => is_numeric($rawBox['top'] ?? null) ? $rawBox['top'] : '',
            'inline_end' => is_numeric($inlineEnd) ? $inlineEnd : '',
            'block_end' => is_numeric($rawBox['bottom'] ?? null) ? $rawBox['bottom'] : '',
            'inline_start' => is_numeric($inlineStart) ? $inlineStart : '',
            'unit' => $unit,
            'linked' => (bool) ($rawBox['isLinked'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $rawSettings
     * @param  array<string, mixed>  $style
     * @param  array<string, mixed>  $bindings
     * @param  array{converted: int, partial: int, unsupported: int, warnings: list<string>, items: list<array<string, mixed>>}  $report
     */
    private function mapGlobalsAndDynamic(array $rawSettings, array &$style, array &$bindings, string $nodeId, array &$report): void
    {
        if (isset($rawSettings['__globals__']) && is_array($rawSettings['__globals__'])) {
            foreach ($rawSettings['__globals__'] as $field => $ref) {
                if (! is_string($field) || ! is_string($ref)) {
                    continue;
                }
                if (preg_match('/globals\/(colors|typography)\?id=([a-zA-Z0-9_\-]+)/', $ref, $m) === 1) {
                    $prefix = $m[1] === 'colors' ? 'color' : 'type';
                    $style[$field] = ['$global' => "{$prefix}.{$m[2]}"];
                    $report['warnings'][] = "ارجاع سراسری [{$ref}] روی [{$nodeId}] تبدیل شد؛ در صورت نبود کیت مقدار پیش‌فرض اعمال می‌شود.";
                }
            }
        }

        if (isset($rawSettings['__dynamic__']) && is_array($rawSettings['__dynamic__'])) {
            foreach ($rawSettings['__dynamic__'] as $field => $tagRaw) {
                if (! is_string($field) || ! is_string($tagRaw)) {
                    continue;
                }
                if (preg_match('/name="([a-zA-Z0-9_\-]+)"/', $tagRaw, $m) === 1 && isset(self::DYNAMIC_TAG_MAP[$m[1]])) {
                    $bindings[$field] = self::DYNAMIC_TAG_MAP[$m[1]];
                } else {
                    $report['warnings'][] = "تگ پویای ناشناخته در فیلد [{$field}] روی [{$nodeId}] پشتیبانی نشد.";
                }
            }
        }
    }

    private function sanitizeCustomCss(string $raw): string
    {
        $cleaned = str_ireplace(['</style', '<style', '<script', '</script'], '', $raw);
        $cleaned = (string) preg_replace('/@import[^;]*;?/i', '', $cleaned);
        $cleaned = (string) preg_replace('/(expression\s*\([^)]*\)|javascript:[^\s;}]*|vbscript:[^\s;}]*)/i', '', $cleaned);

        return trim($cleaned);
    }
}
