<?php

declare(strict_types=1);

use App\Plugins\Actions\PluginManager;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\Models\Plugin;
use App\Plugins\PluginBootstrapper;
use Illuminate\Support\Facades\File;

function makePluginZip(string $zipPath, array $manifest, array $files = []): void
{
    $zip = new ZipArchive;
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Could not create test zip.');
    }
    $zip->addFromString('plugin.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    foreach ($files as $name => $contents) {
        $zip->addFromString($name, $contents);
    }
    $zip->close();
}

it('uninstalls a plugin preserving data by default and removing files and assets', function (): void {
    $slug = 'test-life/uninstall-me';
    $pluginDir = base_path('extensions/plugins/'.$slug);
    $publicDir = public_path('plugins/'.$slug);
    File::deleteDirectory(base_path('extensions/plugins/test-life'));
    File::deleteDirectory(public_path('plugins/test-life'));

    File::ensureDirectoryExists($pluginDir.'/public');
    File::put($pluginDir.'/public/app.js', 'window.test = 1;');

    $manager = app(PluginManager::class);
    $plugin = $manager->install(new PluginManifest(
        id: $slug,
        name: 'Uninstall Test',
        version: '1.0.0',
    ));
    $manager->activate($plugin);

    expect(File::exists($publicDir.'/app.js'))->toBeTrue();

    $manager->uninstall($plugin, purgeData: false);

    expect(Plugin::query()->where('slug', $slug)->exists())->toBeFalse();
    expect(File::isDirectory($pluginDir))->toBeFalse();
    expect(File::isDirectory($publicDir))->toBeFalse();

    File::deleteDirectory(base_path('extensions/plugins/test-life'));
    File::deleteDirectory(public_path('plugins/test-life'));
});

it('updates a plugin from zip with asset versioning and rolls back on failure', function (): void {
    $slug = 'test-life/update-me';
    $tmpDir = storage_path('app/tmp-test-zips');
    File::ensureDirectoryExists($tmpDir);
    File::deleteDirectory(base_path('extensions/plugins/test-life'));
    File::deleteDirectory(public_path('plugins/test-life'));

    $v1Zip = $tmpDir.'/v1.zip';
    $v2Zip = $tmpDir.'/v2.zip';
    $badZip = $tmpDir.'/bad.zip';

    try {
        makePluginZip($v1Zip, [
            'id' => $slug,
            'name' => 'Update Test',
            'version' => '1.0.0',
        ], ['public/style.css' => 'body{color:red}']);

        makePluginZip($v2Zip, [
            'id' => $slug,
            'name' => 'Update Test',
            'version' => '2.0.0',
        ], ['public/style.css' => 'body{color:green}']);

        makePluginZip($badZip, [
            'id' => $slug,
            'name' => 'Update Test',
            'version' => '3.0.0',
        ], ['.htaccess' => 'deny from all']);

        $manager = app(PluginManager::class);
        $plugin = $manager->installFromZip($v1Zip);
        $plugin = $manager->activate($plugin);

        $updated = $manager->updateFromZip($plugin, $v2Zip);
        expect($updated->version)->toBe('2.0.0');
        expect($updated->status)->toBe('active');
        expect(File::get(public_path('plugins/'.$slug.'/style.css')))->toContain('green');
        expect(app(PluginBootstrapper::class)->assetUrl($slug, 'style.css'))->toContain('?v=2.0.0');

        expect(fn () => $manager->updateFromZip($updated, $badZip))->toThrow(RuntimeException::class);
        expect($updated->fresh()?->version)->toBe('2.0.0');
        expect(File::get(public_path('plugins/'.$slug.'/style.css')))->toContain('green');
    } finally {
        File::deleteDirectory($tmpDir);
        File::deleteDirectory(base_path('extensions/plugins/test-life'));
        File::deleteDirectory(public_path('plugins/test-life'));
    }
});

it('isolates plugin exceptions and auto-disables after circuit breaker threshold', function (): void {
    $slug = 'test-life/crasher';
    $manager = app(PluginManager::class);
    $plugin = $manager->install(new PluginManifest(id: $slug, name: 'Crasher', version: '1.0.0'));
    $plugin = $manager->activate($plugin);
    $bootstrapper = app(PluginBootstrapper::class);

    for ($i = 0; $i < 5; $i++) {
        $result = $bootstrapper->runIsolated(app(), $plugin->fresh() ?? $plugin, static function (): never {
            throw new RuntimeException('boom');
        });
        expect($result)->toBeNull();
    }

    expect($plugin->fresh()?->status)->toBe('auto_disabled');
    expect($plugin->fresh()?->error_count)->toBe(5);
});
