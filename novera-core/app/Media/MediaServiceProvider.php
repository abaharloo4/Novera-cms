<?php

declare(strict_types=1);

namespace App\Media;

use App\Core\Contracts\ModuleManifest;
use App\Core\Contracts\ModuleRegistryInterface;
use Illuminate\Support\ServiceProvider;

final class MediaServiceProvider extends ServiceProvider
{
    public function boot(ModuleRegistryInterface $registry): void
    {
        $registry->register(new ModuleManifest(
            id: 'novera.media',
            name: 'Media Library & Upload Security',
            version: '0.1.0',
            dependencies: ['novera.core'],
            isCore: true,
            provider: self::class,
        ));
    }
}
