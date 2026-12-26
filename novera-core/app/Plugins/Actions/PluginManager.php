<?php

declare(strict_types=1);

namespace App\Plugins\Actions;

use App\Core\Actions\AuditLogger;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\Models\Plugin;
use App\Plugins\PluginBootstrapper;
use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use RuntimeException;
use ZipArchive;

final class PluginManager
{
    public function __construct(
        private readonly ExtensionRegistry $registry,
        private readonly AuditLogger $audit,
    ) {}

    public function install(PluginManifest $manifest, bool $isSigned = false): Plugin
    {
        return Plugin::query()->updateOrCreate(
            ['slug' => $manifest->id],
            [
                'name' => $manifest->name,
                'version' => $manifest->version,
                'status' => 'installed',
                'is_signed' => $isSigned,
                'requires_ioncube' => $manifest->requiresIoncube,
                'manifest_json' => $manifest->toArray(),
                'error_count' => 0,
                'last_error' => null,
            ],
        );
    }

    public function verifyPackageIntegrity(string $zipPath, string $expectedSha256): bool
    {
        if (! is_file($zipPath) || $expectedSha256 === '') {
            return false;
        }

        $actual = hash_file('sha256', $zipPath);
        if (! is_string($actual)) {
            return false;
        }

        return hash_equals(strtolower(trim($expectedSha256)), strtolower($actual));
    }

    public function installFromZip(string $zipPath, ?string $expectedSha256 = null): Plugin
    {
        if (! is_file($zipPath)) {
            throw new RuntimeException('فایل ZIP افزونه یافت نشد.');
        }

        if ($expectedSha256 !== null && ! $this->verifyPackageIntegrity($zipPath, $expectedSha256)) {
            throw new RuntimeException('بررسی یکپارچگی (SHA-256) بسته افزونه ناموفق بود.');
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('باز کردن فایل ZIP امکان‌پذیر نیست.');
        }

        try {
            if ($zip->numFiles > 2000) {
                throw new RuntimeException('تعداد فایل‌های داخل بسته از حد مجاز بیشتر است.');
            }

            $totalUncompressed = 0;
            $manifestIndex = null;
            $stripPrefix = '';

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (is_array($stat)) {
                    $totalUncompressed += $stat['size'];
                    if ($totalUncompressed > 52_428_800) {
                        throw new RuntimeException('حجم فایل‌های استخراج‌شده از سقف مجاز (۵۰ مگابایت) بیشتر است.');
                    }
                }

                $opsys = 0;
                $attr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                    $mode = ($attr >> 16) & 0170000;
                    if ($mode === 0120000) {
                        throw new RuntimeException('فایل ZIP حاوی symlink غیرایمن است.');
                    }
                }

                $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (str_contains($entryName, '..') || str_contains($entryName, "\0") || str_starts_with($entryName, '/')) {
                    throw new RuntimeException('فایل ZIP حاوی مسیر غیرایمن است.');
                }

                $base = strtolower(basename($entryName));
                if ($base === '.htaccess' || $base === '.user.ini') {
                    throw new RuntimeException('فایل پیکربندی وب‌سرور (.htaccess/.user.ini) در بسته مجاز نیست.');
                }

                if ($entryName === 'plugin.json') {
                    $manifestIndex = $i;
                    $stripPrefix = '';
                } elseif ($manifestIndex === null && substr_count($entryName, '/') === 1 && str_ends_with($entryName, '/plugin.json')) {
                    $manifestIndex = $i;
                    $stripPrefix = substr($entryName, 0, (int) strpos($entryName, '/') + 1);
                }
            }

            if ($manifestIndex === null) {
                throw new RuntimeException('فایل plugin.json در بسته افزونه یافت نشد.');
            }

            $manifestRaw = $zip->getFromIndex($manifestIndex);
            /** @var mixed $decoded */
            $decoded = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
            if (! is_array($decoded)) {
                throw new RuntimeException('ساختار plugin.json نامعتبر است.');
            }

            $manifest = PluginManifest::fromArray($decoded);
            $targetDir = base_path('extensions/plugins/'.$manifest->id);

            File::ensureDirectoryExists($targetDir);

            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($stripPrefix !== '' && ! str_starts_with($entryName, $stripPrefix)) {
                    continue;
                }

                $relative = $stripPrefix !== '' ? substr($entryName, strlen($stripPrefix)) : $entryName;
                if ($relative === '' || str_ends_with($relative, '/')) {
                    continue;
                }

                $destFile = $targetDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relative);
                File::ensureDirectoryExists(dirname($destFile));
                $contents = $zip->getFromIndex($i);
                if ($contents !== false) {
                    File::put($destFile, $contents);
                }
            }
        } finally {
            $zip->close();
        }

        $plugin = $this->install($manifest, isSigned: false);
        app(PluginBootstrapper::class)->publishAssets($manifest->id, force: true);
        $this->audit->record('plugin.installed', 'plugin', $manifest->id);

        return $plugin;
    }

    public function activate(Plugin $plugin, ?bool $ioncubeAvailableOverride = null): Plugin
    {
        $hasIoncube = $ioncubeAvailableOverride ?? (extension_loaded('ionCube Loader') || app()->environment('local'));

        if ($plugin->requires_ioncube && ! $hasIoncube) {
            throw new RuntimeException(
                "Plugin [{$plugin->slug}] requires the ionCube Loader PHP extension on this host.",
            );
        }

        $manifest = PluginManifest::fromArray($plugin->manifest_json);

        $coreVersion = (string) config('novera.version', '0.1.0');
        if (str_starts_with($manifest->coreCompat, '>=')) {
            $minVersion = trim(substr($manifest->coreCompat, 2));
            if ($minVersion !== '' && version_compare($coreVersion, $minVersion, '<')) {
                throw new RuntimeException(
                    "Plugin [{$plugin->slug}] requires Novera Core {$manifest->coreCompat} (current: {$coreVersion}).",
                );
            }
        }

        foreach ($manifest->dependencies as $dep) {
            $depActive = Plugin::query()->where('slug', $dep)->where('status', 'active')->exists();
            if (! $depActive) {
                throw new RuntimeException("Plugin [{$plugin->slug}] requires active dependency [{$dep}].");
            }
        }

        $plugin->update(['status' => 'active', 'error_count' => 0, 'last_error' => null]);
        $this->registry->registerPlugin($manifest);
        $bootstrapper = app(PluginBootstrapper::class);
        $bootstrapper->publishAssets($plugin->slug, force: true);

        $pluginPath = $bootstrapper->resolvePluginPath($plugin->slug);
        if ($pluginPath !== null && is_dir($pluginPath.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations')) {
            Artisan::call('migrate', [
                '--path' => $pluginPath.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations',
                '--realpath' => true,
                '--force' => true,
            ]);
        }

        $this->audit->record('plugin.activated', 'plugin', $plugin->slug);

        return $plugin;
    }

    public function deactivate(Plugin $plugin): Plugin
    {
        $activeDependents = Plugin::query()
            ->where('status', 'active')
            ->where('slug', '!=', $plugin->slug)
            ->get()
            ->filter(static function (Plugin $other) use ($plugin): bool {
                $deps = $other->manifest_json['dependencies'] ?? [];

                return is_array($deps) && in_array($plugin->slug, $deps, true);
            });

        if ($activeDependents->isNotEmpty()) {
            $names = $activeDependents->pluck('slug')->implode(', ');
            throw new RuntimeException("Cannot deactivate [{$plugin->slug}] because active plugins depend on it: {$names}.");
        }

        $plugin->update(['status' => 'disabled']);
        $this->registry->unregisterPlugin($plugin->slug);
        $this->audit->record('plugin.deactivated', 'plugin', $plugin->slug);

        return $plugin;
    }

    public function uninstall(Plugin $plugin, bool $purgeData = false): void
    {
        $activeDependents = Plugin::query()
            ->where('status', 'active')
            ->where('slug', '!=', $plugin->slug)
            ->get()
            ->filter(static function (Plugin $other) use ($plugin): bool {
                $deps = $other->manifest_json['dependencies'] ?? [];

                return is_array($deps) && in_array($plugin->slug, $deps, true);
            });

        if ($activeDependents->isNotEmpty()) {
            $names = $activeDependents->pluck('slug')->implode(', ');
            throw new RuntimeException("Cannot uninstall [{$plugin->slug}] because active plugins depend on it: {$names}.");
        }

        if ($plugin->status === 'active') {
            $this->deactivate($plugin);
        }

        $bootstrapper = app(PluginBootstrapper::class);
        $pluginPath = $bootstrapper->resolvePluginPath($plugin->slug);

        if ($purgeData && $pluginPath !== null) {
            $migrationsPath = $pluginPath.DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.'migrations';
            if (is_dir($migrationsPath)) {
                Artisan::call('migrate:rollback', [
                    '--path' => $migrationsPath,
                    '--realpath' => true,
                    '--force' => true,
                ]);
            }
        }

        if ($pluginPath !== null && is_dir($pluginPath)) {
            File::deleteDirectory($pluginPath);
        }

        $publicPath = public_path('plugins'.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $plugin->slug));
        if (is_dir($publicPath)) {
            File::deleteDirectory($publicPath);
        }

        $slug = $plugin->slug;
        $plugin->delete();

        $this->audit->record('plugin.uninstalled', 'plugin', $slug, after: ['purge_data' => $purgeData]);
    }

    public function updateFromZip(Plugin $plugin, string $zipPath, ?string $expectedSha256 = null): Plugin
    {
        $wasActive = $plugin->status === 'active';
        $oldAttributes = $plugin->getAttributes();
        $bootstrapper = app(PluginBootstrapper::class);
        $pluginPath = $bootstrapper->resolvePluginPath($plugin->slug);
        $backupDir = null;

        if ($pluginPath !== null && is_dir($pluginPath)) {
            $backupDir = storage_path('app/tmp-plugin-backup-'.bin2hex(random_bytes(8)));
            File::copyDirectory($pluginPath, $backupDir);
        }

        try {
            $updated = $this->installFromZip($zipPath, $expectedSha256);

            if ($updated->slug !== $plugin->slug) {
                throw new RuntimeException("شناسه افزونه در بسته ({$updated->slug}) با افزونه هدف ({$plugin->slug}) مطابقت ندارد.");
            }

            if ($wasActive) {
                $updated = $this->activate($updated);
            }

            $bootstrapper->publishAssets($updated->slug, force: true);
            $this->audit->record('plugin.updated', 'plugin', $updated->slug, after: [
                'from_version' => $oldAttributes['version'] ?? null,
                'to_version' => $updated->version,
            ]);

            return $updated;
        } catch (\Throwable $e) {
            if ($backupDir !== null && is_dir($backupDir)) {
                $targetDir = base_path('extensions/plugins/'.$plugin->slug);
                File::deleteDirectory($targetDir);
                File::ensureDirectoryExists(dirname($targetDir));
                File::moveDirectory($backupDir, $targetDir);
                $bootstrapper->publishAssets($plugin->slug, force: true);
            }

            Plugin::query()->whereKey($plugin->id)->update([
                'name' => $oldAttributes['name'] ?? $plugin->name,
                'version' => $oldAttributes['version'] ?? $plugin->version,
                'status' => $oldAttributes['status'] ?? $plugin->status,
                'manifest_json' => $oldAttributes['manifest_json'] ?? $plugin->manifest_json,
            ]);

            $this->audit->record('plugin.update_rolled_back', 'plugin', $plugin->slug, after: ['error' => $e->getMessage()]);

            throw $e;
        } finally {
            if ($backupDir !== null && is_dir($backupDir)) {
                File::deleteDirectory($backupDir);
            }
        }
    }

    public function recordFatalError(Plugin $plugin, string $error, int $circuitBreakerThreshold = 5): Plugin
    {
        $count = $plugin->error_count + 1;
        $shouldDisable = $count >= $circuitBreakerThreshold;

        $plugin->update([
            'error_count' => $count,
            'last_error' => $error,
            'status' => $shouldDisable ? 'auto_disabled' : $plugin->status,
        ]);

        if ($shouldDisable) {
            $this->registry->unregisterPlugin($plugin->slug);
            $this->audit->record('plugin.auto_disabled', 'plugin', $plugin->slug, after: ['error' => $error]);
        }

        return $plugin;
    }
}
