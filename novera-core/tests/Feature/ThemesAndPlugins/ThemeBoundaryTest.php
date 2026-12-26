<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;

it('enforces the theme boundary: Blade views in extensions/themes must not query Models or DB directly', function (): void {
    $themesDir = base_path('extensions/themes');
    if (! File::isDirectory($themesDir)) {
        expect(true)->toBeTrue();

        return;
    }

    $forbiddenPatterns = [
        '/\\\\?App\\\\Models\\\\/',
        '/\\\\?App\\\\[A-Za-z]+\\\\Models\\\\/',
        '/\\bDB::table\\s*\\(/',
        '/\\bDB::select\\s*\\(/',
        '/::query\\s*\\(/',
    ];

    $violations = [];
    foreach (File::allFiles($themesDir) as $file) {
        if (! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $content = File::get($file->getPathname());
        foreach ($forbiddenPatterns as $pattern) {
            if (preg_match($pattern, $content) === 1) {
                $violations[] = $file->getRelativePathname().' matched '.$pattern;
            }
        }
    }

    expect($violations)->toBe([]);
});
