<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\PageBuilder\Domain\BlockDefinition;
use App\PageBuilder\Domain\BlockRegistry;
use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

final class PluginsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ExtensionRegistry::class, static fn (): ExtensionRegistry => new ExtensionRegistry);
        $this->app->singleton(PluginBootstrapper::class, static fn (): PluginBootstrapper => new PluginBootstrapper);

        $this->app->booting(function (): void {
            if (! $this->app->bound('config') || ! $this->app->bound('db')) {
                return;
            }

            if (Model::getConnectionResolver() === null) {
                Model::setConnectionResolver($this->app->make('db'));
            }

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
    }
}
