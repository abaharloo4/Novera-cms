<?php

declare(strict_types=1);

namespace App\Core\Contracts;

final readonly class ModuleManifest
{
    /**
     * @param  list<string>  $dependencies
     * @param  list<string>  $capabilities
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $version,
        public array $dependencies = [],
        public bool $isCore = false,
        public ?string $provider = null,
        public array $capabilities = [],
    ) {}
}
