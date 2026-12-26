<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

final class HealthChecker
{
    public function __construct(
        private readonly InstallerGuard $installer,
    ) {}

    /**
     * @return array{status: string, checks: array<string, mixed>, checked_at_utc: string}
     */
    public function run(): array
    {
        $dbOk = true;
        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $dbOk = false;
        }

        $env = $this->installer->checkEnvironment();
        $debugInProd = app()->isProduction() && (bool) config('app.debug', false);
        $ok = $dbOk && $env['ok'] && ! $debugInProd;

        return [
            'status' => $ok ? 'healthy' : 'degraded',
            'checks' => [
                'database' => $dbOk,
                'php_version' => $env['php_version'],
                'missing_extensions' => $env['missing_extensions'],
                'writable' => $env['writable'],
                'installer_locked' => $this->installer->isLocked(),
                'debug_in_production' => $debugInProd,
            ],
            'checked_at_utc' => Carbon::now('UTC')->toIso8601String(),
        ];
    }
}
