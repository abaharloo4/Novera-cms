<?php

declare(strict_types=1);

namespace App\Core\Actions;

use App\Core\Models\AuditLog;
use Illuminate\Support\Carbon;

final class AuditLogger
{
    private const string SENSITIVE_PATTERN = '/(secret|password|token|api_key|private_key|card)/i';

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public function record(
        string $action,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $actorType = null,
        ?string $actorId = null,
        ?string $ipAddress = null,
        ?string $userAgent = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_json' => $before !== null ? json_encode($this->mask($before), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
            'after_json' => $after !== null ? json_encode($this->mask($after), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent !== null ? substr($userAgent, 0, 255) : null,
            'created_at' => Carbon::now('UTC'),
        ]);
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @return array<int|string, mixed>
     */
    private function mask(array $data): array
    {
        $masked = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_PATTERN, $key) === 1) {
                $masked[$key] = '***';
            } elseif (is_array($value)) {
                $masked[$key] = $this->mask($value);
            } else {
                $masked[$key] = $value;
            }
        }

        return $masked;
    }
}
