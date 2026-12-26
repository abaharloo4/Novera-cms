<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Contracts\HookBusInterface;
use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use App\Core\Domain\HookBus;
use App\Core\Domain\ModuleRegistry;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(ModuleRegistryInterface::class, static fn (): ModuleRegistry => new ModuleRegistry);

        $this->app->scoped(HookBusInterface::class, fn (): HookBus => new HookBus(
            $this->app->make(LoggerInterface::class),
        ));
    }

    public function boot(ModuleRegistryInterface $registry): void
    {
        $registry->register(new ModuleManifest(
            id: 'novera.core',
            name: 'Novera Core',
            version: '0.1.0',
            isCore: true,
            provider: self::class,
        ));
    }
}
