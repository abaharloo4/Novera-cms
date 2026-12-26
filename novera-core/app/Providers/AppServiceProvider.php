<?php

namespace App\Providers;

use App\Console\Commands\InstallCommand;
use App\Console\Commands\Scheduler\BackupCommand;
use App\Console\Commands\Scheduler\CacheCleanupCommand;
use App\Console\Commands\Scheduler\LicenseRefreshCommand;
use App\Console\Commands\Scheduler\OutboxDispatchCommand;
use App\Console\Commands\Scheduler\PublishScheduledCommand;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
                PublishScheduledCommand::class,
                OutboxDispatchCommand::class,
                CacheCleanupCommand::class,
                LicenseRefreshCommand::class,
                BackupCommand::class,
            ]);
        }

        // Register custom error views
        View::addNamespace('errors', resource_path('views/errors'));

        // Map HTTP error codes to views for non-API web requests
        $this->app->make(ExceptionHandler::class)->renderable(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            $status = $e->getStatusCode();
            $view = match ($status) {
                404 => 'errors::404',
                503 => 'errors::maintenance',
                500 => 'errors::500',
                default => null,
            };

            if ($view === null || ! view()->exists($view)) {
                return null;
            }

            return response()->view($view, [], $status);
        });

        // API rate limiters
        RateLimiter::for('api-auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
