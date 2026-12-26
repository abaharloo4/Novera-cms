<?php

declare(strict_types=1);

namespace Novera\Commerce;

use Illuminate\Support\ServiceProvider;

final class CommerceServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $routes = __DIR__.'/../routes/web.php';
        if (is_file($routes)) {
            $this->loadRoutesFrom($routes);
        }
    }
}
