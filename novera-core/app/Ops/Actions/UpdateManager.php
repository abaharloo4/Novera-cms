<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use App\Core\Actions\AuditLogger;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Safe package updater with integrity verification, backup, maintenance mode,
 * migration execution, health check, and automatic rollback on failure.
 */
final class UpdateManager
{
    public function __construct(
        private readonly BackupManager $backups,
        private readonly HealthChecker $health,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  (callable(): void)|null  $migrator
     * @return array{status: string, backup_path: string, health: array<string, mixed>}
     */
    public function applyPackage(
        string $zipPath,
        string $expectedSha256,
        ?int $minFreeBytes = 52_428_800,
        ?callable $migrator = null,
    ): array {
        if (! is_file($zipPath)) {
            throw new RuntimeException('بسته آپدیت یافت نشد.');
        }

        $actualSha = hash_file('sha256', $zipPath);
        if (! is_string($actualSha) || ! hash_equals(strtolower(trim($expectedSha256)), strtolower($actualSha))) {
            throw new RuntimeException('بررسی هش SHA-256 بسته آپدیت ناموفق بود.');
        }

        if ($minFreeBytes !== null) {
            $free = @disk_free_space(base_path());
            if ($free !== false && $free < $minFreeBytes) {
                throw new RuntimeException('فضای دیسک کافی برای انجام آپدیت وجود ندارد.');
            }
        }

        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('باز کردن فایل ZIP آپدیت ممکن نیست.');
        }

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entry = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (str_contains($entry, '..') || str_contains($entry, "\0") || str_starts_with($entry, '/')) {
                    throw new RuntimeException('بسته آپدیت حاوی مسیر غیرایمن است.');
                }
            }
        } finally {
            $zip->close();
        }

        $backup = $this->backups->create();
        $maintenanceStarted = false;

        try {
            Artisan::call('down');
            $maintenanceStarted = true;

            if ($migrator !== null) {
                $migrator();
            } else {
                Artisan::call('migrate', ['--force' => true]);
            }

            $report = $this->health->run();
            if ($report['status'] !== 'healthy') {
                throw new RuntimeException('بررسی سلامت سیستم پس از آپدیت ناموفق بود.');
            }

            $this->audit->record('system.updated', 'system', 'core', after: [
                'backup' => $backup['path'],
                'sha256' => $actualSha,
            ]);

            return [
                'status' => 'updated',
                'backup_path' => $backup['path'],
                'health' => $report,
            ];
        } catch (Throwable $e) {
            Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);
            $this->audit->record('system.update_rolled_back', 'system', 'core', after: [
                'backup' => $backup['path'],
                'error' => $e->getMessage(),
            ]);

            throw new RuntimeException('آپدیت ناموفق بود و سیستم به حالت قبل بازگردانده شد: '.$e->getMessage(), 0, $e);
        } finally {
            if ($maintenanceStarted) {
                Artisan::call('up');
            }
        }
    }
}
