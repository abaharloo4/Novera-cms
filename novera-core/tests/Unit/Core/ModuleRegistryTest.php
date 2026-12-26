<?php

declare(strict_types=1);

use App\Core\Contracts\ModuleManifest;
use App\Core\Domain\Exceptions\CoreModuleImmutableException;
use App\Core\Domain\Exceptions\CyclicModuleDependencyException;
use App\Core\Domain\Exceptions\MissingModuleDependencyException;
use App\Core\Domain\ModuleRegistry;

it('resolves module boot order respecting dependencies', function (): void {
    $registry = new ModuleRegistry;

    $registry->register(new ModuleManifest(id: 'seo', name: 'SEO', version: '1.0.0', dependencies: ['content']));
    $registry->register(new ModuleManifest(id: 'content', name: 'Content', version: '1.0.0', dependencies: ['core']));
    $registry->register(new ModuleManifest(id: 'core', name: 'Core', version: '1.0.0', isCore: true));

    $ids = array_map(static fn (ModuleManifest $m): string => $m->id, $registry->bootOrder());

    expect($ids)->toBe(['core', 'content', 'seo']);
});

it('rejects cyclic module dependencies', function (): void {
    $registry = new ModuleRegistry;

    $registry->register(new ModuleManifest(id: 'a', name: 'A', version: '1.0.0', dependencies: ['b']));
    $registry->register(new ModuleManifest(id: 'b', name: 'B', version: '1.0.0', dependencies: ['a']));

    $registry->bootOrder();
})->throws(CyclicModuleDependencyException::class);

it('rejects missing module dependencies', function (): void {
    $registry = new ModuleRegistry;

    $registry->register(new ModuleManifest(id: 'seo', name: 'SEO', version: '1.0.0', dependencies: ['nonexistent']));

    $registry->bootOrder();
})->throws(MissingModuleDependencyException::class);

it('prevents disabling core modules while allowing optional toggles', function (): void {
    $registry = new ModuleRegistry;

    $registry->register(new ModuleManifest(id: 'core', name: 'Core', version: '1.0.0', isCore: true));
    $registry->register(new ModuleManifest(id: 'optional', name: 'Optional', version: '1.0.0', isCore: false));

    $registry->disable('optional');
    expect($registry->isEnabled('optional'))->toBeFalse();

    $registry->enable('optional');
    expect($registry->isEnabled('optional'))->toBeTrue();

    expect(fn () => $registry->disable('core'))->toThrow(CoreModuleImmutableException::class);
});
