<?php

declare(strict_types=1);

namespace App\PageBuilder;

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\PageBuilder\Domain\BlockRegistry;
use Illuminate\Support\ServiceProvider;

final class PageBuilderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(BlockRegistry::class, static fn (): BlockRegistry => new BlockRegistry);
    }

    public function boot(ModuleRegistryInterface $registry): void
    {
        $registry->register(new ModuleManifest(
            id: 'novera.page_builder',
            name: 'Novera Page Builder (Free Core)',
            version: '0.1.0',
            dependencies: ['novera.core', 'novera.themes', 'novera.plugins'],
            isCore: true,
            provider: self::class,
        ));
    }
}
