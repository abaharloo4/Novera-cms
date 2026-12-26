<?php

declare(strict_types=1);

use App\Themes\Actions\ThemeManager;
use Illuminate\Support\Facades\File;

it('resolves child theme -> parent theme -> novera-default view paths in order', function (): void {
    $parentSlug = 'test-parent-theme';
    $childSlug = 'test-child-theme';
    $parentDir = base_path('extensions/themes/'.$parentSlug);
    $childDir = base_path('extensions/themes/'.$childSlug);

    File::deleteDirectory($parentDir);
    File::deleteDirectory($childDir);

    try {
        File::ensureDirectoryExists($parentDir.'/views');
        File::put($parentDir.'/theme.json', json_encode([
            'id' => $parentSlug,
            'name' => 'Parent Test',
            'version' => '1.0.0',
        ]));

        File::ensureDirectoryExists($childDir.'/views');
        File::put($childDir.'/theme.json', json_encode([
            'id' => $childSlug,
            'name' => 'Child Test',
            'version' => '1.0.0',
            'parent' => $parentSlug,
        ]));

        $manager = app(ThemeManager::class);
        $manager->install($parentSlug);
        $manager->install($childSlug);
        $manager->activate($childSlug);

        $paths = $manager->viewPaths();
        expect($paths[0])->toBe($childDir.DIRECTORY_SEPARATOR.'views');
        expect($paths[1])->toBe($parentDir.DIRECTORY_SEPARATOR.'views');
        expect($paths[2])->toBe(base_path('extensions/themes/novera-default').DIRECTORY_SEPARATOR.'views');

        expect(fn () => $manager->uninstall($parentSlug))->toThrow(RuntimeException::class);
        expect(fn () => $manager->uninstall($childSlug))->toThrow(RuntimeException::class);
        expect(fn () => $manager->uninstall(ThemeManager::DEFAULT_THEME))->toThrow(RuntimeException::class);

        $manager->activate(ThemeManager::DEFAULT_THEME);
        $manager->uninstall($childSlug);
        $manager->uninstall($parentSlug);

        expect(File::isDirectory($childDir))->toBeFalse();
        expect(File::isDirectory($parentDir))->toBeFalse();
    } finally {
        File::deleteDirectory($parentDir);
        File::deleteDirectory($childDir);
    }
});

it('falls back to novera-default via TemplateResolver when active theme omits a view', function (): void {
    $manager = app(ThemeManager::class);
    expect($manager->resolveView('storefront.nonexistent-view'))
        ->toBe('novera-default::storefront.nonexistent-view');
});
