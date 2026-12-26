<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

use InvalidArgumentException;

final class DocumentSchemaValidator
{
    public const int MAX_DEPTH = 12;

    public const int MAX_NODES = 5000;

    public const int MAX_BYTES = 2_097_152;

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

        $version = $document['schema_version'] ?? null;
        if ($version !== 1) {
            throw new InvalidArgumentException('Unsupported or missing document schema_version (expected 1).');
        }

        if (! isset($document['sections']) || ! is_array($document['sections'])) {
            throw new InvalidArgumentException('Document must contain a sections array.');
        }

        $nodeCount = 0;
        $sanitizedSections = [];

        foreach ($document['sections'] as $section) {
            if (! is_array($section)) {
                throw new InvalidArgumentException('Each section must be an object.');
            }
            /** @var array<string, mixed> $sectionArray */
            $sectionArray = $section;
            $sanitizedSections[] = $this->validateNode($sectionArray, 1, $nodeCount, $registry);
        }

        return [
            'schema_version' => 1,
            'type' => is_string($document['type'] ?? null) ? $document['type'] : 'page',
            'meta' => is_array($document['meta'] ?? null) ? $document['meta'] : [],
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
        $block = $registry->get($type);
        $nodeSchemaVersion = is_int($node['schema_version'] ?? null) ? $node['schema_version'] : 1;

        if ($block !== null) {
            if ($block->migrator !== null && $nodeSchemaVersion < $block->schemaVersion) {
                $rawSettings = ($block->migrator)($rawSettings, $nodeSchemaVersion);
                $nodeSchemaVersion = $block->schemaVersion;
            }

            if ($block->settingsSchema !== []) {
                $rawSettings = array_intersect_key($rawSettings, $block->settingsSchema);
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

        return [
            'id' => $id,
            'type' => $type,
            'schema_version' => $nodeSchemaVersion,
            'settings' => $rawSettings,
            'style' => is_array($node['style'] ?? null) ? $node['style'] : [],
            'bindings' => is_array($node['bindings'] ?? null) ? $node['bindings'] : [],
            'conditions' => is_array($node['conditions'] ?? null) ? $node['conditions'] : [],
            'children' => $children,
        ];
    }
}
