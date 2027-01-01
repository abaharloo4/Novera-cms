<?php

declare(strict_types=1);

namespace Acme\SampleExt;

use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\ServiceProvider;

final class SampleExtServiceProvider extends ServiceProvider
{
    public function boot(ExtensionRegistry $registry): void
    {
        $registry->registerExtension('routes', 'acme.ping', ['uri' => '/acme/ping'], 'acme/sample-ext');
    }
}
