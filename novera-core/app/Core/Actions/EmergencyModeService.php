<?php

declare(strict_types=1);

namespace App\Core\Actions;

use Illuminate\Support\Facades\Cache;

final class EmergencyModeService
{
    private const string CACHE_KEY = 'novera:security:emergency_mode';

    public function activate(string $reason, ?string $actorId = null): void
    {
        Cache::forever(self::CACHE_KEY, [
            'active' => true,
            'reason' => trim($reason),
            'actor_id' => $actorId,
            'activated_at' => time(),
            'flags' => [
                'payments_disabled' => true,
                'plugins_disabled' => true,
                'api_disabled' => true,
                'registration_disabled' => true,
            ],
        ]);
    }

    public function deactivate(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function isActive(): bool
    {
        $state = Cache::get(self::CACHE_KEY);

        return is_array($state) && ($state['active'] ?? false) === true;
    }

    /**
     * @return array{payments_disabled: bool, plugins_disabled: bool, api_disabled: bool, registration_disabled: bool}
     */
    public function flags(): array
    {
        $state = Cache::get(self::CACHE_KEY);
        if (is_array($state) && is_array($state['flags'] ?? null)) {
            $flags = $state['flags'];

            return [
                'payments_disabled' => (bool) ($flags['payments_disabled'] ?? false),
                'plugins_disabled' => (bool) ($flags['plugins_disabled'] ?? false),
                'api_disabled' => (bool) ($flags['api_disabled'] ?? false),
                'registration_disabled' => (bool) ($flags['registration_disabled'] ?? false),
            ];
        }

        return [
            'payments_disabled' => false,
            'plugins_disabled' => false,
            'api_disabled' => false,
            'registration_disabled' => false,
        ];
    }
}
