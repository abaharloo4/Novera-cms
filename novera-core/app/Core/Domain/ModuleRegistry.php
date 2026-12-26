<?php

declare(strict_types=1);

namespace App\Core\Domain;

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\Core\Domain\Exceptions\CoreModuleImmutableException;
use App\Core\Domain\Exceptions\CyclicModuleDependencyException;
use App\Core\Domain\Exceptions\MissingModuleDependencyException;

final class ModuleRegistry implements ModuleRegistryInterface
{
    /** @var array<string, ModuleManifest> */
    private array $manifests = [];

    /** @var array<string, bool> */
    private array $enabled = [];

    public function register(ModuleManifest $manifest): void
    {
        $this->manifests[$manifest->id] = $manifest;
        $this->enabled[$manifest->id] = true;
    }

    public function bootOrder(): array
    {
        $resolved = [];
        $visiting = [];
        $visited = [];

        foreach ($this->manifests as $id => $manifest) {
            if (! $this->isEnabled($id)) {
                continue;
            }

            $this->visit($id, $visiting, $visited, $resolved);
        }

        return $resolved;
    }

    public function all(): array
    {
        return $this->manifests;
    }

    public function get(string $id): ?ModuleManifest
    {
        return $this->manifests[$id] ?? null;
    }

    public function has(string $id): bool
    {
        return isset($this->manifests[$id]);
    }

    public function isEnabled(string $id): bool
    {
        return ($this->enabled[$id] ?? false) === true;
    }

    public function enable(string $id): void
    {
        if (! isset($this->manifests[$id])) {
            return;
        }

        $this->enabled[$id] = true;
    }

    public function disable(string $id): void
    {
        $manifest = $this->manifests[$id] ?? null;

        if ($manifest === null) {
            return;
        }

        if ($manifest->isCore) {
            throw CoreModuleImmutableException::cannotDisable($id);
        }

        $this->enabled[$id] = false;
    }

    /**
     * @param  array<string, true>  $visiting
     * @param  array<string, true>  $visited
     * @param  list<ModuleManifest>  $resolved
     */
    private function visit(string $id, array &$visiting, array &$visited, array &$resolved): void
    {
        if (isset($visited[$id])) {
            return;
        }

        if (isset($visiting[$id])) {
            $cycle = array_keys($visiting);
            $cycle[] = $id;
            throw CyclicModuleDependencyException::forCycle($cycle);
        }

        $manifest = $this->manifests[$id];
        $visiting[$id] = true;

        foreach ($manifest->dependencies as $dependencyId) {
            if (! isset($this->manifests[$dependencyId]) || ! $this->isEnabled($dependencyId)) {
                throw MissingModuleDependencyException::forDependency($id, $dependencyId);
            }

            $this->visit($dependencyId, $visiting, $visited, $resolved);
        }

        unset($visiting[$id]);
        $visited[$id] = true;
        $resolved[] = $manifest;
    }
}
