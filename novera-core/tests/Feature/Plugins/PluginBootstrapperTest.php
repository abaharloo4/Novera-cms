<?php

declare(strict_types=1);

use App\Plugins\Actions\PluginManager;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\PluginBootstrapper;
use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\Facades\File;
use Test\SamplePlugin\SamplePluginServiceProvider;

it('bootstraps active plugins with PSR-4 autoloading, service providers, and public asset publishing', function () {
    $pluginDir = base_path('extensions/plugins/test/sample-plugin');
    $publicDir = public_path('plugins/test/sample-plugin');

    File::deleteDirectory($pluginDir);
    File::deleteDirectory($publicDir);

    File::ensureDirectoryExists($pluginDir.'/src');
    File::ensureDirectoryExists($pluginDir.'/public');

    File::put($pluginDir.'/public/editor.js', 'console.log("sample-plugin-loaded");');
    File::put($pluginDir.'/src/SamplePluginServiceProvider.php', <<<'PHP'
<?php

declare(strict_types=1);

namespace Test\SamplePlugin;

use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Support\ServiceProvider;

final class SamplePluginServiceProvider extends ServiceProvider
{
    public static int $bootCount = 0;

    public function register(): void
    {
        $this->app->instance('sample.plugin.registered', true);
    }

    public function boot(ExtensionRegistry $registry): void
    {
        self::$bootCount++;
        $registry->registerExtension(
            'blocks',
            'sample-widget',
            ['title' => 'Sample Widget'],
            source: 'test/sample-plugin',
        );
    }
}
PHP);

    $manifest = new PluginManifest(
        id: 'test/sample-plugin',
        name: 'Sample Plugin',
        version: '1.0.0',
        capabilities: ['builder.blocks.register', 'core.providers.register'],
        autoloadPsr4: ['Test\\SamplePlugin\\' => 'src/'],
        providers: ['Test\\SamplePlugin\\SamplePluginServiceProvider'],
    );

    $manager = app(PluginManager::class);
    $plugin = $manager->install($manifest);
    $manager->activate($plugin);

    try {
        $bootstrapper = new PluginBootstrapper;
        $registry = app(ExtensionRegistry::class);

        $bootstrapper->bootstrap(app(), $registry);

        expect(class_exists('Test\\SamplePlugin\\SamplePluginServiceProvider'))->toBeTrue();
        expect(app()->bound('sample.plugin.registered'))->toBeTrue();
        expect($registry->get('blocks', 'sample-widget'))->toBe(['title' => 'Sample Widget']);
        expect(SamplePluginServiceProvider::$bootCount)->toBe(1);
        expect(File::exists($publicDir.'/editor.js'))->toBeTrue();
        expect(File::get($publicDir.'/editor.js'))->toContain('sample-plugin-loaded');
    } finally {
        File::deleteDirectory(base_path('extensions/plugins/test'));
        File::deleteDirectory(public_path('plugins/test'));
    }
});
