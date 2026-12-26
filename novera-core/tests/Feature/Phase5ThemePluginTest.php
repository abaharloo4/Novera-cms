<?php

declare(strict_types=1);

use App\Core\Actions\RbacManager;
use App\Core\Models\Role;
use App\Filament\Resources\Themes\ThemeResource;
use App\Models\User;
use App\Plugins\Actions\PluginManager;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\Registries\ExtensionRegistry;
use App\Themes\Actions\ThemeManager;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\File;

it('manages themes via ThemeManager with DB persistence and default fallback (T05-02)', function (): void {
    $manager = app(ThemeManager::class);

    // Fallback to novera-default when no theme is active in DB
    expect($manager->activeSlug())->toBe(ThemeManager::DEFAULT_THEME);

    $altSlug = 'novera-alt-test';
    $altDir = base_path("extensions/themes/{$altSlug}");
    File::ensureDirectoryExists($altDir.'/views/layouts');
    File::put($altDir.'/theme.json', json_encode([
        'id' => $altSlug,
        'name' => 'Alt Test Theme',
        'version' => '1.0.0',
        'min_core' => '0.1.0',
    ]));

    try {
        $installed = $manager->install($altSlug);
        expect($installed->slug)->toBe($altSlug);

        $active = $manager->activate($altSlug);
        expect($active->is_active)->toBeTrue();
        expect($manager->activeSlug())->toBe($altSlug);

        // Switching back preserves both records
        $manager->activate(ThemeManager::DEFAULT_THEME);
        expect($manager->activeSlug())->toBe(ThemeManager::DEFAULT_THEME);
    } finally {
        File::deleteDirectory($altDir);
    }
});

it('blocks deactivating a plugin when another active plugin depends on it (T05-04)', function (): void {
    $manager = app(PluginManager::class);

    $base = $manager->install(new PluginManifest(
        id: 'acme/base',
        name: 'Base Plugin',
        version: '1.0.0',
    ));
    $child = $manager->install(new PluginManifest(
        id: 'acme/child',
        name: 'Child Plugin',
        version: '1.0.0',
        dependencies: ['acme/base'],
    ));

    $manager->activate($base);
    $manager->activate($child);

    expect(fn () => $manager->deactivate($base))
        ->toThrow(RuntimeException::class);

    // Once child is deactivated, base can be safely deactivated
    $manager->deactivate($child);
    $manager->deactivate($base);
    expect($base->fresh()?->status)->toBe('disabled');
});

it('rejects activating a plugin whose core_compat exceeds current core version (T05-04)', function (): void {
    $manager = app(PluginManager::class);
    $future = $manager->install(new PluginManifest(
        id: 'acme/future',
        name: 'Future Plugin',
        version: '2.0.0',
        coreCompat: '>=99.0.0',
    ));

    expect(fn () => $manager->activate($future))
        ->toThrow(RuntimeException::class);
});

it('installs valid theme ZIPs safely, rejects unsafe ZIPs, and gates ThemeResource (T05-03)', function (): void {
    $this->seed(RolesSeeder::class);
    $cm = User::factory()->create();
    app(RbacManager::class)->assignRole($cm, Role::query()->where('slug', 'content-manager')->firstOrFail());
    $this->actingAs($cm);
    expect(ThemeResource::canViewAny())->toBeFalse();

    $manager = app(ThemeManager::class);
    $zipPath = tempnam(sys_get_temp_dir(), 'nvr_theme_').'.zip';
    $badZipPath = tempnam(sys_get_temp_dir(), 'nvr_bad_theme_').'.zip';
    $slug = 'novera-zip-test';
    $themeDir = $manager->themePath($slug);

    try {
        $zip = new ZipArchive;
        $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('theme.json', json_encode(['id' => $slug, 'name' => 'ZIP Theme', 'version' => '1.0.0']));
        $zip->addFromString('views/layouts/app.blade.php', '<html><body>ZIP Theme</body></html>');
        $zip->close();

        $installed = $manager->installFromZip($zipPath);
        expect($installed->slug)->toBe($slug);
        expect(is_file($themeDir.'/views/layouts/app.blade.php'))->toBeTrue();

        $bad = new ZipArchive;
        $bad->open($badZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $bad->addFromString('theme.json', json_encode(['id' => 'bad-theme', 'name' => 'Bad', 'version' => '1.0.0']));
        $bad->addFromString('.htaccess', 'php_flag engine on');
        $bad->close();

        expect(fn () => $manager->installFromZip($badZipPath))
            ->toThrow(RuntimeException::class);
    } finally {
        @unlink($zipPath);
        @unlink($badZipPath);
        File::deleteDirectory($themeDir);
    }
});

it('exercises routes, admin_nav, blocks, permissions, and template_slots via fixture plugin (T05-05)', function (): void {
    $fixtureDir = base_path('tests/fixtures/sample-plugin');
    $manifestData = json_decode((string) file_get_contents($fixtureDir.'/plugin.json'), true);
    $manifest = PluginManifest::fromArray($manifestData);

    $registry = app(ExtensionRegistry::class);
    $registry->registerPlugin($manifest);

    /** @var callable(ExtensionRegistry, string): void $register */
    $register = require $fixtureDir.'/register.php';
    $register($registry, $manifest->id);

    expect($registry->get('routes', 'acme.ping'))->toBe(['uri' => '/acme/ping']);
    expect($registry->get('admin_nav', 'acme.menu'))->toBe(['label' => 'نمونه']);
    expect($registry->get('blocks', 'acme.card'))->toBe(['label' => 'کارت نمونه']);
    expect($registry->get('permissions', 'acme.manage'))->toBe(['label' => 'مدیریت نمونه']);
    expect($registry->get('template_slots', 'storefront.after_header'))->toBe(['view' => 'sample::banner']);
});

it('rejects plugin ZIP install when sha256 digest does not match (T07-05)', function (): void {
    $zipPath = tempnam(sys_get_temp_dir(), 'nvr_sha_').'.zip';
    file_put_contents($zipPath, 'fake-plugin-zip');

    try {
        $manager = app(PluginManager::class);
        $actual = hash_file('sha256', $zipPath);

        expect($manager->verifyPackageIntegrity($zipPath, (string) $actual))->toBeTrue();
        expect($manager->verifyPackageIntegrity($zipPath, str_repeat('0', 64)))->toBeFalse();
        expect(fn () => $manager->installFromZip($zipPath, str_repeat('0', 64)))
            ->toThrow(RuntimeException::class);
    } finally {
        @unlink($zipPath);
    }
});
