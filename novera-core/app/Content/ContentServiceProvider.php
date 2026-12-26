<?php

declare(strict_types=1);

namespace App\Content;

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use Illuminate\Support\ServiceProvider;

final class ContentServiceProvider extends ServiceProvider
{
    public function boot(ModuleRegistryInterface $registry): void
    {
        $registry->register(new ModuleManifest(
            id: 'novera.content',
            name: 'Content, CPT & Custom Fields',
            version: '0.1.0',
            dependencies: ['novera.core', 'novera.localization'],
            isCore: true,
            provider: self::class,
        ));
    }
}
