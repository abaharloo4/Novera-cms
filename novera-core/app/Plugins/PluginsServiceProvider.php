<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\Core\Models\Permission;
use App\PageBuilder\Domain\BlockDefinition;
use App\PageBuilder\Domain\BlockRegistry;
use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

final class PluginsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ExtensionRegistry::class, static fn (): ExtensionRegistry => new ExtensionRegistry);
        $this->app->singleton(PluginBootstrapper::class, static fn (): PluginBootstrapper => new PluginBootstrapper);

        $this->app->booting(function (): void {
            $this->app->make(PluginBootstrapper::class)->bootstrap(
                $this->app,
                $this->app->make(ExtensionRegistry::class),
            );
        });
    }

    public function boot(
        ModuleRegistryInterface $registry,
        ExtensionRegistry $extensionRegistry,
    ): void {
        $registry->register(new ModuleManifest(
            id: 'novera.plugins',
            name: 'Plugin SDK, Capabilities & License Client',
            version: '0.1.0',
            dependencies: ['novera.core'],
            isCore: true,
            provider: self::class,
        ));

        $blockRegistry = $this->app->make(BlockRegistry::class);
        foreach ($extensionRegistry->all('blocks') as $entry) {
            if (is_array($entry) && ($entry['definition'] ?? null) instanceof BlockDefinition) {
                $blockRegistry->register($entry['definition']);
            }
        }

        $this->syncPluginPermissions($extensionRegistry);
    }

    private function syncPluginPermissions(ExtensionRegistry $registry): void
    {
        try {
            if (! Schema::hasTable('permissions')) {
                return;
            }

            foreach ($registry->all('permissions') as $permKey => $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $source = is_string($entry['source'] ?? null) ? $entry['source'] : 'plugin';
                $def = $entry['definition'] ?? null;
                $slug = is_array($def) && is_string($def['slug'] ?? null) ? $def['slug'] : (string) $permKey;
                $name = is_array($def) && is_string($def['name'] ?? null) ? $def['name'] : $slug;
                $module = is_array($def) && is_string($def['module'] ?? null) ? $def['module'] : $source;

                if ($slug === '') {
                    continue;
                }

                Permission::query()->firstOrCreate(
                    ['slug' => $slug],
                    ['name' => $name, 'module' => $module],
                );
            }
        } catch (Throwable) {
            // Ignore during early boot/migrations
        }
    }
}
