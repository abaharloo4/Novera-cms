<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use InvalidArgumentException;

final class DocumentSchemaValidator
{
    public const int MAX_DEPTH = 12;

    public const int MAX_NODES = 5000;

    public const int MAX_BYTES = 2_097_152;

    public function __construct(
        private readonly DocumentMigrator $migrator = new DocumentMigrator,
    ) {}

    /**
     * Validate document structure and limits; returns normalized document array.
     *
     * @param  array<string, mixed>  $document
     * @return array<string, mixed>
     */
    public function validate(array $document, BlockRegistry $registry): array
    {
        $encoded = json_encode($document, JSON_THROW_ON_ERROR);
        if (strlen($encoded) > self::MAX_BYTES) {
            throw new InvalidArgumentException('Document JSON exceeds maximum allowed size of 2MB.');
        }

        $migrated = $this->migrator->migrate($document);

        if (! isset($migrated['sections']) || ! is_array($migrated['sections'])) {
            throw new InvalidArgumentException('Document must contain a sections array.');
        }

        $nodeCount = 0;
        $sanitizedSections = [];

        foreach ($migrated['sections'] as $section) {
            if (! is_array($section)) {
                throw new InvalidArgumentException('Each section must be an object.');
            }
            /** @var array<string, mixed> $sectionArray */
            $sectionArray = $section;
            $sanitizedSections[] = $this->validateNode($sectionArray, 1, $nodeCount, $registry);
        }

        return [
            'schema_version' => DocumentMigrator::CURRENT_VERSION,
            'type' => is_string($migrated['type'] ?? null) ? $migrated['type'] : 'page',
            'meta' => is_array($migrated['meta'] ?? null) ? $migrated['meta'] : [],
            'sections' => $sanitizedSections,
        ];
    }

    /**
     * @param  array<string, mixed>  $node
     * @return array<string, mixed>
     */
    private function validateNode(array $node, int $depth, int &$nodeCount, BlockRegistry $registry): array
    {
        if ($depth > self::MAX_DEPTH) {
            throw new InvalidArgumentException('Document nesting depth exceeds maximum allowed depth of '.self::MAX_DEPTH.'.');
        }

        $nodeCount++;
        if ($nodeCount > self::MAX_NODES) {
            throw new InvalidArgumentException('Document exceeds maximum allowed node count of '.self::MAX_NODES.'.');
        }

        $id = is_string($node['id'] ?? null) && $node['id'] !== ''
            ? (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $node['id'])
            : 'n'.$nodeCount;

        $type = is_string($node['type'] ?? null) && $node['type'] !== ''
            ? $node['type']
            : throw new InvalidArgumentException("Node [{$id}] is missing a valid type.");

        /** @var array<string, mixed> $rawSettings */
        $rawSettings = is_array($node['settings'] ?? null) ? $node['settings'] : [];
        $widget = $registry->getWidget($type);
        $nodeSchemaVersion = is_int($node['schema_version'] ?? null) ? $node['schema_version'] : 1;

        if ($widget !== null) {
            if ($widget->migrator !== null && $nodeSchemaVersion < $widget->version) {
                $rawSettings = ($widget->migrator)($rawSettings, $nodeSchemaVersion);
                $nodeSchemaVersion = $widget->version;
            }

            if ($widget->controls !== []) {
                $rawSettings = array_intersect_key($rawSettings, $widget->controls);
            }
        }

        $children = [];
        if (isset($node['children']) && is_array($node['children'])) {
            foreach ($node['children'] as $child) {
                if (is_array($child)) {
                    /** @var array<string, mixed> $childArray */
                    $childArray = $child;
                    $children[] = $this->validateNode($childArray, $depth + 1, $nodeCount, $registry);
                }
            }
        }

        /** @var array<string, mixed> $rawMeta */
        $rawMeta = is_array($node['meta'] ?? null) ? $node['meta'] : [];
        $sanitizedMeta = $rawMeta;
        if (isset($rawMeta['custom_css_id']) && is_string($rawMeta['custom_css_id'])) {
            $sanitizedMeta['custom_css_id'] = (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $rawMeta['custom_css_id']);
        }
        if (isset($rawMeta['custom_classes']) && is_string($rawMeta['custom_classes'])) {
            $tokens = preg_split('/\s+/', trim($rawMeta['custom_classes'])) ?: [];
            $safeClasses = [];
            foreach ($tokens as $tok) {
                if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_\-]*$/', $tok) === 1) {
                    $safeClasses[] = $tok;
                }
            }
            $sanitizedMeta['custom_classes'] = implode(' ', $safeClasses);
        }

        /** @var array<string, mixed> $rawVisibility */
        $rawVisibility = is_array($node['visibility'] ?? null) ? $node['visibility'] : [];
        $visibility = [
            'desktop' => array_key_exists('desktop', $rawVisibility) ? (bool) $rawVisibility['desktop'] : true,
            'tablet' => array_key_exists('tablet', $rawVisibility) ? (bool) $rawVisibility['tablet'] : true,
            'mobile' => array_key_exists('mobile', $rawVisibility) ? (bool) $rawVisibility['mobile'] : true,
        ];

        $rawClasses = is_array($node['classes'] ?? null) ? $node['classes'] : [];
        $classes = [];
        foreach ($rawClasses as $cls) {
            if (is_string($cls) && preg_match('/^[a-zA-Z_][a-zA-Z0-9_\-]*$/', $cls) === 1) {
                $classes[] = $cls;
            }
        }

        return [
            'id' => $id,
            'type' => $type,
            'schema_version' => $nodeSchemaVersion,
            'label' => is_string($node['label'] ?? null) ? $node['label'] : '',
            'locked' => (bool) ($node['locked'] ?? false),
            'hidden' => (bool) ($node['hidden'] ?? false),
            'settings' => $rawSettings,
            'style' => is_array($node['style'] ?? null) ? $node['style'] : [],
            'classes' => array_values(array_unique($classes)),
            'visibility' => $visibility,
            'motion' => is_array($node['motion'] ?? null) ? $node['motion'] : [],
            'meta' => $sanitizedMeta,
            'bindings' => is_array($node['bindings'] ?? null) ? $node['bindings'] : [],
            'conditions' => is_array($node['conditions'] ?? null) ? $node['conditions'] : [],
            'children' => $children,
        ];
    }
}
