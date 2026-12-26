<?php

declare(strict_types=1);

namespace App\SeoSearch;

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\SeoSearch\Contracts\SearchProviderInterface;
use App\SeoSearch\Domain\DatabaseSearchProvider;
use Illuminate\Support\ServiceProvider;

final class SeoSearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SearchProviderInterface::class, static fn (): DatabaseSearchProvider => new DatabaseSearchProvider);
    }

    public function boot(ModuleRegistryInterface $registry): void
    {
        $registry->register(new ModuleManifest(
            id: 'novera.seo_search',
            name: 'SEO, Redirects & Search',
            version: '0.1.0',
            dependencies: ['novera.core', 'novera.localization'],
            isCore: true,
            provider: self::class,
        ));
    }
}
