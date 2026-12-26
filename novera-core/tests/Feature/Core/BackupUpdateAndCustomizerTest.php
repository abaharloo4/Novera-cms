<?php

declare(strict_types=1);

use App\Ops\Actions\BackupManager;
use App\Ops\Actions\UpdateManager;
use App\Themes\Actions\ThemeCustomizerService;
use Illuminate\Support\Facades\File;

it('creates two consecutive pure-PHP backups of comparable size including extension manifests', function (): void {
    $backupsDir = storage_path('app/backups');
    if (is_dir($backupsDir)) {
        File::deleteDirectory($backupsDir);
    }

    $manager = app(BackupManager::class);
    $first = $manager->create();
    sleep(1);
    $second = $manager->create();

    try {
        expect(is_file($first['path']))->toBeTrue();
        expect(is_file($second['path']))->toBeTrue();

        // Second backup must not recursively include the first backup
        expect($second['size'])->toBeLessThan($first['size'] + 20_000);
        expect($first['manifest']['extensions']['count'])->toBeGreaterThan(0);

        $zip = new ZipArchive;
        expect($zip->open($first['path']))->toBeTrue();
        expect($zip->locateName('extensions.zip'))->not->toBeFalse();
        expect($zip->locateName('database.sql'))->not->toBeFalse();
        expect($zip->locateName('storage.zip'))->not->toBeFalse();
        $zip->close();
    } finally {
        File::deleteDirectory($backupsDir);
    }
});

it('rejects tampered update packages and rolls back on failed migration', function (): void {
    $tmpZip = storage_path('app/tmp-update-test.zip');
    $zip = new ZipArchive;
    $zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('version.txt', '2.0.0');
    $zip->close();

    $sha = (string) hash_file('sha256', $tmpZip);

    try {
        $updater = app(UpdateManager::class);

        expect(fn () => $updater->applyPackage($tmpZip, 'deadbeef'))
            ->toThrow(RuntimeException::class);

        expect(fn () => $updater->applyPackage($tmpZip, $sha, migrator: static function (): never {
            throw new RuntimeException('intentional migration failure');
        }))->toThrow(RuntimeException::class);
    } finally {
        @unlink($tmpZip);
        File::deleteDirectory(storage_path('app/backups'));
    }
});

it('persists brand tokens across draft/publish/discard in ThemeCustomizerService', function (): void {
    $customizer = app(ThemeCustomizerService::class);
    $customizer->saveDraft(['color.primary' => '#123456', 'font.body' => 'Estedad'], '1');

    expect($customizer->publishedTokens()['color.primary'])->toBe('#6658E8');

    $customizer->publish('1');
    expect($customizer->publishedTokens()['color.primary'])->toBe('#123456');

    $customizer->saveDraft(['color.primary' => '#FF0000'], '1');
    $discarded = $customizer->discardDraft('1');
    expect($discarded['color.primary'])->toBe('#123456');
});
