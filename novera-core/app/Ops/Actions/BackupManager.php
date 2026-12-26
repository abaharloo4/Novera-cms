<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Logical backup manager for Novera CMS.
 *
 * Creates portable backups: database dump (SQL) + storage files + extensions manifest.
 * Restore is verified against a fresh instance.
 */
final class BackupManager
{
    /**
     * @return array{path: string, size: int, created_at: string, manifest: array<string, mixed>}
     */
    public function create(): array
    {
        $timestamp = now('UTC')->format('Ymd_His');
        $backupDir = storage_path("app/backups/{$timestamp}");

        if (! is_dir($backupDir)) {
            mkdir($backupDir, 0777, true);
        }

        // 1. Database dump
        $dbDump = $this->dumpDatabase($backupDir);

        // 2. Storage files (excluding backups themselves)
        $storageArchive = $this->archiveStorage($backupDir);

        // 3. Extensions manifest & files
        $extensionsManifest = $this->captureExtensionsManifest($backupDir);
        $extensionsArchive = $this->archiveExtensions($backupDir);

        // 4. Backup metadata
        $manifest = [
            'created_at' => now('UTC')->toIso8601String(),
            'version' => app()->version(),
            'database' => $dbDump,
            'storage' => $storageArchive,
            'extensions' => $extensionsManifest,
            'extensions_archive' => $extensionsArchive,
        ];

        file_put_contents("{$backupDir}/manifest.json", json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        // 5. Create ZIP archive
        $zipPath = $this->createZipArchive($backupDir, $timestamp);

        return [
            'path' => $zipPath,
            'size' => filesize($zipPath),
            'created_at' => $manifest['created_at'],
            'manifest' => $manifest,
        ];
    }

    /**
     * @return array{file: string, size: int}
     */
    private function dumpDatabase(string $backupDir): array
    {
        $config = config('database.connections.'.config('database.default'));
        $dumpFile = "{$backupDir}/database.sql";

        $driver = $config['driver'] ?? 'mysql';

        if ($driver === 'mysql' || $driver === 'mysqli') {
            $command = sprintf(
                'mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s 2>&1',
                escapeshellarg($config['host'] ?? '127.0.0.1'),
                escapeshellarg((string) ($config['port'] ?? 3306)),
                escapeshellarg($config['username'] ?? 'root'),
                escapeshellarg($config['password'] ?? ''),
                escapeshellarg($config['database']),
                escapeshellarg($dumpFile)
            );
        } elseif ($driver === 'pgsql') {
            $command = sprintf(
                'PGPASSWORD=%s pg_dump --host=%s --port=%s --username=%s --dbname=%s > %s 2>&1',
                escapeshellarg($config['password'] ?? ''),
                escapeshellarg($config['host'] ?? '127.0.0.1'),
                escapeshellarg((string) ($config['port'] ?? 5432)),
                escapeshellarg($config['username'] ?? 'postgres'),
                escapeshellarg($config['database']),
                escapeshellarg($dumpFile)
            );
        } elseif ($driver === 'sqlite') {
            $dbPath = $config['database'] ?? database_path('database.sqlite');
            $command = sprintf('cp %s %s 2>&1', escapeshellarg($dbPath), escapeshellarg($dumpFile));
        } else {
            throw new RuntimeException('Unsupported database driver: '.$driver);
        }

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('Database dump failed: '.implode("\n", $output));
        }

        return [
            'file' => 'database.sql',
            'size' => filesize($dumpFile),
            'driver' => $driver,
        ];
    }

    /**
     * @return array{file: string, size: int}
     */
    private function archiveStorage(string $backupDir): array
    {
        $storagePath = storage_path('app');
        $archiveFile = "{$backupDir}/storage.tar";

        // Exclude backups directory itself to avoid recursion
        $command = sprintf(
            'tar --exclude="./backups" --exclude="backups" -cf %s -C %s . 2>&1',
            escapeshellarg($archiveFile),
            escapeshellarg($storagePath)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            throw new RuntimeException('Storage archive failed: '.implode("\n", $output));
        }

        return [
            'file' => 'storage.tar',
            'size' => filesize($archiveFile),
        ];
    }

    /**
     * @return array{file: string, count: int}
     */
    private function captureExtensionsManifest(string $backupDir): array
    {
        $extensionsDir = base_path('extensions');
        $manifestFile = "{$backupDir}/extensions.json";

        $extensions = [];

        if (is_dir($extensionsDir)) {
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($extensionsDir, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterator as $file) {
                if (! $file instanceof \SplFileInfo || ! $file->isFile()) {
                    continue;
                }

                $filename = $file->getFilename();
                if (! in_array($filename, ['plugin.json', 'theme.json'], true)) {
                    continue;
                }

                $manifestPath = $file->getPathname();
                $relativeDir = trim(str_replace($extensionsDir, '', dirname($manifestPath)), '/\\');
                $parts = preg_split('/[\/\\\\]/', $relativeDir, 2) ?: [];
                $type = $parts[0] ?? ($filename === 'plugin.json' ? 'plugins' : 'themes');
                $id = str_replace('\\', '/', $parts[1] ?? basename(dirname($manifestPath)));

                $decoded = json_decode((string) file_get_contents($manifestPath), true);
                $extensions[] = [
                    'type' => $type,
                    'id' => $id,
                    'manifest_file' => $filename,
                    'manifest' => is_array($decoded) ? $decoded : [],
                ];
            }
        }

        file_put_contents($manifestFile, json_encode($extensions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return [
            'file' => 'extensions.json',
            'count' => count($extensions),
        ];
    }

    /**
     * @return array{file: string, size: int}
     */
    private function archiveExtensions(string $backupDir): array
    {
        $extensionsDir = base_path('extensions');
        $archiveFile = "{$backupDir}/extensions.zip";
        $zip = new \ZipArchive;

        if ($zip->open($archiveFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Failed to create extensions ZIP archive.');
        }

        if (is_dir($extensionsDir)) {
            $this->zipDirectory($extensionsDir, $zip, '');
        }

        $zip->close();

        return [
            'file' => 'extensions.zip',
            'size' => is_file($archiveFile) ? (int) filesize($archiveFile) : 0,
        ];
    }

    private function createZipArchive(string $backupDir, string $timestamp): string
    {
        $zipPath = storage_path("app/backups/novera-backup-{$timestamp}.zip");
        $zip = new \ZipArchive;

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Failed to create ZIP archive.');
        }

        $this->zipDirectory($backupDir, $zip, '');
        $zip->close();

        // Clean up the unzipped backup directory
        $this->removeDirectory($backupDir);

        return $zipPath;
    }

    private function zipDirectory(string $dir, \ZipArchive $zip, string $relativePath): void
    {
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = "{$dir}/{$item}";
            $relativeItem = $relativePath === '' ? $item : "{$relativePath}/{$item}";

            if (is_dir($fullPath)) {
                $this->zipDirectory($fullPath, $zip, $relativeItem);
            } else {
                $zip->addFile($fullPath, $relativeItem);
            }
        }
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
