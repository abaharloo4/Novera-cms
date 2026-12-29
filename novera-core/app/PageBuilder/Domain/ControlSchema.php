<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final class ControlSchema
{
    /** @var list<string> */
    public const array ALLOWED_TYPES = [
        'text',
        'textarea',
        'richtext',
        'number',
        'responsive_number',
        'url',
        'select',
        'choose',
        'slider',
        'toggle',
        'boolean',
        'media',
        'repeater',
        'color',
        'gradient',
        'typography',
        'dimensions',
        'border',
        'box_shadow',
        'text_shadow',
        'css_filter',
        'background',
        'icon',
        'gallery',
        'link',
        'date_time',
        'code',
        'query',
        'hidden',
        'heading',
        'divider',
        'popover',
    ];

    /** @var array<string, string> */
    private const array SHORTHAND_TYPE_MAP = [
        'string' => 'text',
        'str' => 'text',
        'text' => 'textarea',
        'int' => 'number',
        'integer' => 'number',
        'float' => 'number',
        'bool' => 'toggle',
        'boolean' => 'toggle',
        'url' => 'url',
    ];

    /**
     * Normalize structured or legacy shorthand control schemas into standard control definitions.
     *
     * @param  array<string, mixed>  $rawSchema
     * @return array<string, array<string, mixed>>
     */
    public static function normalize(array $rawSchema): array
    {
        $normalized = [];

        foreach ($rawSchema as $key => $spec) {
            if (! is_string($key) || $key === '') {
                continue;
            }

            if (is_string($spec)) {
                $mapped = self::SHORTHAND_TYPE_MAP[strtolower(trim($spec))] ?? 'text';
                $normalized[$key] = [
                    'type' => $mapped,
                    'tab' => 'content',
                    'section' => 'عمومی',
                    'default' => $mapped === 'number' ? 0 : ($mapped === 'toggle' ? false : ''),
                ];

                continue;
            }

            if (! is_array($spec)) {
                continue;
            }

            $type = is_string($spec['type'] ?? null) ? strtolower(trim($spec['type'])) : 'text';
            if (! in_array($type, self::ALLOWED_TYPES, true)) {
                $type = self::SHORTHAND_TYPE_MAP[$type] ?? 'text';
            }

            $entry = $spec;
            $entry['type'] = $type;
            $entry['tab'] = in_array($spec['tab'] ?? null, ['content', 'style', 'advanced'], true)
                ? $spec['tab']
                : 'content';
            $entry['section'] = is_string($spec['section'] ?? null) && trim($spec['section']) !== ''
                ? $spec['section']
                : 'عمومی';

            if (! array_key_exists('default', $entry)) {
                $entry['default'] = match ($type) {
                    'number', 'slider', 'responsive_number' => 0,
                    'toggle', 'boolean' => false,
                    'repeater', 'gallery', 'dimensions', 'typography', 'border', 'background', 'link', 'query', 'popover' => [],
                    default => '',
                };
            }

            /** @var array<string, mixed> $entry */
            $normalized[$key] = $entry;
        }

        return $normalized;
    }

    /**
     * @param  array<string, array<string, mixed>>  $controls
     * @return array<string, mixed>
     */
    public static function extractDefaults(array $controls): array
    {
        $defaults = [];
        foreach ($controls as $key => $control) {
            if (array_key_exists('default', $control)) {
                $defaults[$key] = $control['default'];
            }
        }

        return $defaults;
    }
}
