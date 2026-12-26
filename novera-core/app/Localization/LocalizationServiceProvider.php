<?php

declare(strict_types=1);

namespace App\Localization;

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\Localization\Domain\LocaleManager;
use Illuminate\Support\ServiceProvider;

final class LocalizationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(LocaleManager::class, static fn (): LocaleManager => new LocaleManager);
    }

    public function boot(ModuleRegistryInterface $registry): void
    {
        $registry->register(new ModuleManifest(
            id: 'novera.localization',
            name: 'Iran Localization & Multilingual',
            version: '0.1.0',
            dependencies: ['novera.core'],
            isCore: true,
            provider: self::class,
        ));
    }
}
