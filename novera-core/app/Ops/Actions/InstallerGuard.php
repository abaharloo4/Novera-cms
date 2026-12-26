<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class InstallerGuard
{
    /** @var list<string> */
    private const array REQUIRED_EXTENSIONS = [
        'pdo',
        'mbstring',
        'openssl',
        'json',
        'ctype',
        'fileinfo',
    ];

    /** @var list<string> */
    private const array RECOMMENDED_EXTENSIONS = [
        'sodium',
        'intl',
        'gd',
    ];

    /**
     * @return array{ok: bool, php_version: string, missing_extensions: list<string>, missing_recommended: list<string>, writable: array<string, bool>}
     */
    public function checkEnvironment(?string $phpVersion = null): array
    {
        $currentPhp = $phpVersion ?? PHP_VERSION;
        $missing = [];
        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            if (! extension_loaded($ext)) {
                $missing[] = $ext;
            }
        }

        $missingRecommended = [];
        foreach (self::RECOMMENDED_EXTENSIONS as $ext) {
            if (! extension_loaded($ext)) {
                $missingRecommended[] = $ext;
            }
        }

        $writable = [
            'storage' => is_writable(storage_path()),
            'bootstrap_cache' => is_writable(base_path('bootstrap/cache')),
        ];

        $phpOk = version_compare($currentPhp, '8.3.0', '>=');
        $allWritable = ! in_array(false, $writable, true);

        return [
            'ok' => $phpOk && $missing === [] && $allWritable,
            'php_version' => $currentPhp,
            'missing_extensions' => $missing,
            'missing_recommended' => $missingRecommended,
            'writable' => $writable,
        ];
    }

    public function lock(string $version): void
    {
        if ($this->isLocked()) {
            throw new RuntimeException('Installer is already permanently locked.');
        }

        DB::table('installation_state')->insert([
            'version' => $version,
            'is_locked' => true,
            'installed_at' => Carbon::now('UTC'),
            'created_at' => Carbon::now('UTC'),
            'updated_at' => Carbon::now('UTC'),
        ]);
    }

    public function isLocked(): bool
    {
        if (! DB::getSchemaBuilder()->hasTable('installation_state')) {
            return false;
        }

        return DB::table('installation_state')->where('is_locked', true)->exists();
    }
}
