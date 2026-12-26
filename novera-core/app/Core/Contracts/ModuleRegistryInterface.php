<?php

declare(strict_types=1);

namespace App\Core\Contracts;

interface ModuleRegistryInterface
{
    public function register(ModuleManifest $manifest): void;

    /**
     * @return list<ModuleManifest>
     */
    public function bootOrder(): array;

    /**
     * @return array<string, ModuleManifest>
     */
    public function all(): array;

    public function get(string $id): ?ModuleManifest;

    public function has(string $id): bool;

    public function isEnabled(string $id): bool;

    public function enable(string $id): void;

    public function disable(string $id): void;
}
