<?php

declare(strict_types=1);

namespace App\Core\Actions;

use App\Core\Models\Setting;
use Illuminate\Support\Facades\Crypt;

final class SettingsStore
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function set(
        string $scope,
        string $key,
        mixed $value,
        string $type = 'string',
        string $scopeId = '',
        ?string $actorId = null,
    ): Setting {
        $isSecret = $type === 'secret';
        $encoded = $this->encodeValue($value, $type);
        $storedValue = $isSecret && $encoded !== null ? Crypt::encryptString($encoded) : $encoded;

        $existing = Setting::query()
            ->where('scope', $scope)
            ->where('scope_id', $scopeId)
            ->where('key', $key)
            ->first();

        $before = $existing !== null
            ? ['value' => $existing->is_encrypted ? '***' : $existing->value]
            : null;

        $setting = Setting::query()->updateOrCreate(
            ['scope' => $scope, 'scope_id' => $scopeId, 'key' => $key],
            ['type' => $type, 'value' => $storedValue, 'is_encrypted' => $isSecret],
        );

        $this->audit->record(
            action: 'settings.updated',
            entityType: 'setting',
            entityId: "{$scope}:{$scopeId}:{$key}",
            before: $before,
            after: ['value' => $isSecret ? '***' : $encoded],
            actorType: $actorId !== null ? 'user' : 'system',
            actorId: $actorId,
        );

        return $setting;
    }

    public function get(string $scope, string $key, mixed $default = null, string $scopeId = ''): mixed
    {
        $setting = Setting::query()
            ->where('scope', $scope)
            ->where('scope_id', $scopeId)
            ->where('key', $key)
            ->first();

        if ($setting === null || $setting->value === null) {
            return $default;
        }

        $raw = $setting->is_encrypted ? Crypt::decryptString($setting->value) : $setting->value;

        return $this->decodeValue($raw, $setting->type);
    }

    private function encodeValue(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'bool' => $value ? '1' : '0',
            'int' => (string) (int) (is_scalar($value) ? $value : 0),
            'json' => json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            default => is_scalar($value) ? (string) $value : '',
        };
    }

    private function decodeValue(string $raw, string $type): mixed
    {
        return match ($type) {
            'bool' => $raw === '1',
            'int' => (int) $raw,
            'json' => json_decode($raw, true, 512, JSON_THROW_ON_ERROR),
            default => $raw,
        };
    }
}
