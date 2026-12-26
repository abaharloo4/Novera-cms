<?php

declare(strict_types=1);

namespace App\Ops\Actions;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Sudo Mode — temporary privilege elevation for sensitive operations.
 *
 * A user must re-authenticate (password confirmation) to enter sudo mode.
 * sudo mode grants a short-lived session flag that allows sensitive
 * operations (emergency mode, security settings, user management).
 */
final class SudoManager
{
    public const string SUDO_SESSION_KEY = 'sudo_authenticated';

    public const int SUDO_TTL_SECONDS = 300; // 5 minutes

    /**
     * Grant sudo mode for the current session.
     */
    public function grant(string $userId): void
    {
        Cache::put(
            "sudo:{$userId}",
            true,
            Carbon::now()->addSeconds(self::SUDO_TTL_SECONDS)
        );
    }

    /**
     * Check if the user currently has sudo mode active.
     */
    public function has(string $userId): bool
    {
        return Cache::has("sudo:{$userId}");
    }

    /**
     * Revoke sudo mode.
     */
    public function revoke(string $userId): void
    {
        Cache::forget("sudo:{$userId}");
    }

    /**
     * Require sudo mode — throw if not active.
     */
    public function require(string $userId): void
    {
        if (! $this->has($userId)) {
            throw new \RuntimeException('Sudo mode required for this operation.');
        }
    }
}
