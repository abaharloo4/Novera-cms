<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Plugins\Actions\PluginManager;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\Models\Plugin;
use App\Plugins\Registries\ExtensionRegistry;
use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class PluginBootstrapper
{
    private ?ClassLoader $classLoader = null;

    /** @var array<string, true> */
    private static array $bootedPlugins = [];

    public function bootstrap(Application $app, ExtensionRegistry $registry): void
    {
        if (! $this->canQueryPlugins()) {
            return;
        }

        $activePlugins = Plugin::query()->where('status', 'active')->get();

        if ($activePlugins->isEmpty()) {
            return;
        }

        $loader = $this->getClassLoader();
        $hasPsr4 = false;

        foreach ($activePlugins as $plugin) {
            $pluginPath = $this->resolvePluginPath($plugin->slug);
            if ($pluginPath === null) {
                continue;
            }

            try {
                $manifest = PluginManifest::fromArray($plugin->manifest_json);
                $registry->registerPlugin($manifest);

                $realRoot = realpath($pluginPath);
                foreach ($manifest->autoloadPsr4 as $namespace => $relativePath) {
                    $normalizedNs = rtrim($namespace, '\\').'\\';
                    $cleanRel = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
                    if (str_contains($cleanRel, '..')) {
                        continue;
                    }
                    $fullPath = $pluginPath.DIRECTORY_SEPARATOR.$cleanRel;
                    $realFull = realpath($fullPath);
                    if ($realRoot !== false && $realFull !== false && str_starts_with($realFull, $realRoot.DIRECTORY_SEPARATOR)) {
                        $loader->addPsr4($normalizedNs, $realFull);
                        $hasPsr4 = true;
                    }
                }

                $this->publishAssets($plugin->slug, $pluginPath, force: false);
            } catch (Throwable $e) {
                $this->recordFailure($app, $plugin, $e);
            }
        }

        if ($hasPsr4) {
            $loader->register(true);
        }

        foreach ($activePlugins as $plugin) {
            $pluginPath = $this->resolvePluginPath($plugin->slug);
            if ($pluginPath === null) {
                continue;
            }

            try {
                $manifest = PluginManifest::fromArray($plugin->manifest_json);

                if ($manifest->providers !== [] && ! $manifest->hasCapability('core.providers.register')) {
                    continue;
                }

                foreach ($manifest->providers as $providerClass) {
                    $bootKey = $plugin->slug.'::'.$providerClass;
                    if (isset(self::$bootedPlugins[$bootKey])) {
                        continue;
                    }

                    if (class_exists($providerClass)) {
                        self::$bootedPlugins[$bootKey] = true;
                        $app->register($providerClass);
                    }
                }
            } catch (Throwable $e) {
                $this->recordFailure($app, $plugin, $e);
            }
        }
    }

    public function resolvePluginPath(string $slug): ?string
    {
        $candidates = [
            base_path('extensions/plugins/'.$slug),
            base_path('extensions/plugins/'.str_replace('/', '-', $slug)),
            base_path('extensions/plugins/'.basename($slug)),
        ];

        foreach ($candidates as $path) {
            if (is_dir($path)) {
                return $path;
            }
        }

        return null;
    }

    public function publishAssets(string $slug, ?string $pluginPath = null, bool $force = false): void
    {
        $resolvedPath = $pluginPath ?? $this->resolvePluginPath($slug);
        if ($resolvedPath === null) {
            return;
        }

        $sourcePublic = $resolvedPath.DIRECTORY_SEPARATOR.'public';
        if (! is_dir($sourcePublic)) {
            return;
        }

        $targetPublic = public_path('plugins'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $slug));

        if (! $force && is_dir($targetPublic)) {
            return;
        }

        File::ensureDirectoryExists($targetPublic);
        File::copyDirectory($sourcePublic, $targetPublic);
    }

    public function assetUrl(string $slug, string $relativePath): string
    {
        $cleanPath = ltrim(str_replace('\\', '/', $relativePath), '/');
        $version = Plugin::query()->where('slug', $slug)->value('version');
        $url = asset('plugins/'.$slug.'/'.$cleanPath);

        if (is_string($version) && $version !== '') {
            return $url.'?v='.rawurlencode($version);
        }

        return $url;
    }

    /**
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn|null
     */
    public function runIsolated(Application $app, Plugin $plugin, callable $callback): mixed
    {
        try {
            return $callback();
        } catch (Throwable $e) {
            $this->recordFailure($app, $plugin, $e);

            return null;
        }
    }

    private function canQueryPlugins(): bool
    {
        try {
            if (Model::getConnectionResolver() === null) {
                return false;
            }

            return Schema::hasTable('plugins');
        } catch (Throwable) {
            return false;
        }
    }

    private function getClassLoader(): ClassLoader
    {
        if ($this->classLoader === null) {
            $this->classLoader = new ClassLoader;
        }

        return $this->classLoader;
    }

    private function recordFailure(Application $app, Plugin $plugin, Throwable $e): void
    {
        report($e);

        try {
            $app->make(PluginManager::class)->recordFatalError($plugin, $e->getMessage());
        } catch (Throwable) {
            // Avoid secondary failure during early bootstrap
        }
    }
}
