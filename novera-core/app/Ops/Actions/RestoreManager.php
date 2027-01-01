<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use RuntimeException;

/**
 * Restore manager for Novera CMS backups.
 *
 * Restores database dump, storage files, and extensions manifest from a backup ZIP.
 */
final class RestoreManager
{
    /**
     * Restore a backup ZIP to the current instance.
     *
     * @param  string  $zipPath  Path to backup ZIP file
     * @return array{restored_at: string, database: bool, storage: bool, extensions: int}
     */
    public function restore(string $zipPath): array
    {
        if (! is_file($zipPath)) {
            throw new RuntimeException('Backup ZIP not found: '.$zipPath);
        }

        $extractDir = storage_path('app/backups/restore_'.now('UTC')->format('Ymd_His'));
        mkdir($extractDir, 0700, true);

        $zip = new \ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Failed to open backup ZIP.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $opsys = 0;
            $attr = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                $mode = ($attr >> 16) & 0170000;
                if ($mode === 0120000) {
                    $zip->close();
                    throw new RuntimeException('Backup ZIP contains unsafe symlink entry.');
                }
            }
            $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (str_contains($entryName, '..') || str_contains($entryName, "\0") || str_starts_with($entryName, '/')) {
                $zip->close();
                throw new RuntimeException('Backup ZIP contains unsafe path entry.');
            }
        }

        $zip->extractTo($extractDir);
        $zip->close();

        try {
            $manifestPath = "{$extractDir}/manifest.json";
            if (! is_file($manifestPath)) {
                throw new RuntimeException('Backup manifest not found.');
            }

            $manifest = json_decode(file_get_contents($manifestPath), true);

            // 1. Restore database
            $this->restoreDatabase("{$extractDir}/database.sql", $manifest['database']['driver'] ?? null);

            // 2. Restore storage
            $this->restoreStorage("{$extractDir}/storage.zip");

            // 3. Extensions manifest (informational only - extensions must be installed separately)
            $extensionCount = $manifest['extensions']['count'] ?? 0;

            return [
                'restored_at' => now('UTC')->toIso8601String(),
                'database' => true,
                'storage' => true,
                'extensions' => $extensionCount,
            ];
        } finally {
            $this->removeDirectory($extractDir);
        }
    }

    /**
     * Verify that a backup ZIP is valid and restorable.
     *
     * @return array{valid: bool, errors: list<string>}
     */
    public function verify(string $zipPath): array
    {
        $errors = [];

        if (! is_file($zipPath)) {
            return ['valid' => false, 'errors' => ['Backup ZIP not found.']];
        }

        $zip = new \ZipArchive;
        if ($zip->open($zipPath) !== true) {
            return ['valid' => false, 'errors' => ['Failed to open ZIP.']];
        }

        // Check required files exist
        $required = ['manifest.json', 'database.sql', 'storage.zip', 'extensions.json'];
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = $zip->getNameIndex($i);
        }

        foreach ($required as $file) {
            if (! in_array($file, $names, true)) {
                $errors[] = "Missing required file: {$file}";
            }
        }

        $zip->close();

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    private function restoreDatabase(string $dumpFile, ?string $driver): void
    {
        if (! is_file($dumpFile)) {
            throw new RuntimeException('Database dump not found.');
        }

        $config = config('database.connections.'.config('database.default'));
        $driver = $driver ?? $config['driver'] ?? 'mysql';

        if ($driver === 'mysql' || $driver === 'mysqli') {
            $command = sprintf(
                'mysql --host=%s --port=%s --user=%s --password=%s %s < %s 2>&1',
                escapeshellarg($config['host'] ?? '127.0.0.1'),
                escapeshellarg((string) ($config['port'] ?? 3306)),
                escapeshellarg($config['username'] ?? 'root'),
                escapeshellarg($config['password'] ?? ''),
                escapeshellarg($config['database']),
                escapeshellarg($dumpFile)
            );
        } elseif ($driver === 'pgsql') {
            $command = sprintf(
                'PGPASSWORD=%s psql --host=%s --port=%s --username=%s --dbname=%s -f %s 2>&1',
                escapeshellarg($config['password'] ?? ''),
                escapeshellarg($config['host'] ?? '127.0.0.1'),
                escapeshellarg((string) ($config['port'] ?? 5432)),
                escapeshellarg($config['username'] ?? 'postgres'),
                escapeshellarg($config['database']),
                escapeshellarg($dumpFile)
            );
        } elseif ($driver === 'sqlite') {
            $dbPath = (string) ($config['database'] ?? database_path('database.sqlite'));
            if (! copy($dumpFile, $dbPath)) {
                throw new RuntimeException('SQLite database restore copy failed.');
            }

            return;
        } else {
            throw new RuntimeException('Unsupported database driver: '.$driver);
        }

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('Database restore failed: '.implode("\n", $output));
        }
    }

    private function restoreStorage(string $archiveFile): void
    {
        if (! is_file($archiveFile)) {
            throw new RuntimeException('Storage archive not found.');
        }

        $storagePath = storage_path('app');
        if (! is_dir($storagePath)) {
            mkdir($storagePath, 0775, true);
        }

        $zip = new \ZipArchive;
        if ($zip->open($archiveFile) !== true) {
            throw new RuntimeException('Failed to open storage ZIP archive.');
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $opsys = 0;
            $attr = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                $mode = ($attr >> 16) & 0170000;
                if ($mode === 0120000) {
                    $zip->close();
                    throw new RuntimeException('Storage ZIP contains unsafe symlink entry.');
                }
            }
            $entryName = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (str_contains($entryName, '..') || str_contains($entryName, "\0") || str_starts_with($entryName, '/')) {
                $zip->close();
                throw new RuntimeException('Storage ZIP contains unsafe path entry.');
            }
        }

        if (! $zip->extractTo($storagePath)) {
            $zip->close();
            throw new RuntimeException('Storage restore extraction failed.');
        }

        $zip->close();
    }

    private function removeDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = "{$dir}/{$item}";
            if (is_dir($path)) {
                $this->removeDirectory($path);
            } else {
                unlink($path);
            }
        }

        rmdir($dir);
    }
}
