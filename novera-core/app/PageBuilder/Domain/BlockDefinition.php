<?php

declare(strict_types=1);

namespace App\PageBuilder\Domain;

final readonly class BlockDefinition
{
    /**
     * @param  array<string, array<string, mixed>>  $settingsSchema
     * @param  callable(array<string, mixed>, string, string): string  $renderer
     * @param  (callable(array<string, mixed>, int): array<string, mixed>)|null  $migrator
     */
    public function __construct(
        public string $type,
        public string $label,
        public string $category,
        public string $icon,
        public int $schemaVersion,
        public bool $isDynamic,
        public array $settingsSchema,
        public mixed $renderer,
        public mixed $migrator = null,
    ) {}
}
