<?php

declare(strict_types=1);

use App\Ops\Actions\BackupManager;
use App\Ops\Actions\RestoreManager;

it('verifies and restores a backup archive created by BackupManager including storage files', function (): void {
    $markerPath = storage_path('app/restore_probe_marker.txt');
    $markerContent = 'novera-restore-ok-'.uniqid('', true);
    file_put_contents($markerPath, $markerContent);

    $tmpDb = tempnam(sys_get_temp_dir(), 'nv_bkp_');
    expect($tmpDb)->not->toBeFalse();
    $sqlitePath = $tmpDb.'.sqlite';
    @unlink($tmpDb);
    file_put_contents($sqlitePath, '');

    $previousConnection = config('database.default');
    $previousDatabase = config('database.connections.sqlite.database');
    $zipPath = null;

    try {
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $sqlitePath,
        ]);

        $backup = app(BackupManager::class)->create();
        $zipPath = $backup['path'];

        expect(is_file($zipPath))->toBeTrue();

        @unlink($markerPath);
        expect(is_file($markerPath))->toBeFalse();

        $restoreManager = app(RestoreManager::class);
        $verification = $restoreManager->verify($zipPath);
        expect($verification['valid'])->toBeTrue();
        expect($verification['errors'])->toBe([]);

        $result = $restoreManager->restore($zipPath);
        expect($result['database'])->toBeTrue();
        expect($result['storage'])->toBeTrue();

        expect(is_file($markerPath))->toBeTrue();
        expect(file_get_contents($markerPath))->toBe($markerContent);
    } finally {
        config([
            'database.default' => $previousConnection,
            'database.connections.sqlite.database' => $previousDatabase,
        ]);
        @unlink($markerPath);
        @unlink($sqlitePath);
        if (is_string($zipPath) && is_file($zipPath)) {
            @unlink($zipPath);
        }
    }
});
