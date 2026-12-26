<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use App\Core\Actions\AuditLogger;
use App\Core\Actions\SettingsStore;
use Illuminate\Support\Facades\DB;

final class EmergencyMode
{
    public function __construct(
        private readonly SettingsStore $settings,
        private readonly AuditLogger $audit,
    ) {}

    public function activate(?string $actorId = null, string $reason = 'Manual emergency trigger'): void
    {
        $this->settings->set('global', 'emergency_mode', true, type: 'bool', actorId: $actorId);

        if (DB::getSchemaBuilder()->hasTable('personal_access_tokens')) {
            DB::table('personal_access_tokens')->delete();
        }

        if (DB::getSchemaBuilder()->hasTable('sessions')) {
            DB::table('sessions')->delete();
        }

        $this->audit->record(
            action: 'security.emergency_mode_activated',
            entityType: 'system',
            entityId: 'emergency',
            after: ['reason' => $reason],
            actorType: $actorId !== null ? 'user' : 'system',
            actorId: $actorId,
        );
    }

    public function deactivate(?string $actorId = null): void
    {
        $this->settings->set('global', 'emergency_mode', false, type: 'bool', actorId: $actorId);
        $this->audit->record(
            action: 'security.emergency_mode_deactivated',
            entityType: 'system',
            entityId: 'emergency',
            actorType: $actorId !== null ? 'user' : 'system',
            actorId: $actorId,
        );
    }

    public function isActive(): bool
    {
        return (bool) $this->settings->get('global', 'emergency_mode', false);
    }
}
