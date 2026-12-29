<?php

declare(strict_types=1);

namespace App\Notifications\Actions;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

final class OtpService
{
    /**
     * @return array{issued: bool, code: string, reason: string|null}
     */
    public function issue(
        string $mobile,
        int $length = 6,
        int $ttlSeconds = 180,
        int $cooldownSeconds = 60,
        int $maxAttempts = 5,
    ): array {
        $key = $this->cacheKey($mobile);
        $cooldownKey = "{$key}:cooldown";

        if ($cooldownSeconds > 0 && Cache::has($cooldownKey)) {
            return ['issued' => false, 'code' => '', 'reason' => 'cooldown'];
        }

        $safeLength = max(4, min(6, $length));
        $min = 10 ** ($safeLength - 1);
        $max = (10 ** $safeLength) - 1;
        $code = (string) random_int($min, $max);

        Cache::put($key, [
            'hash' => Hash::make($code),
            'attempts' => 0,
            'max_attempts' => max(1, $maxAttempts),
            'expires_at' => time() + $ttlSeconds,
        ], max(1, $ttlSeconds));

        if ($cooldownSeconds > 0) {
            Cache::put($cooldownKey, true, $cooldownSeconds);
        }

        return ['issued' => true, 'code' => $code, 'reason' => null];
    }

    /**
     * @return array{verified: bool, reason: string|null}
     */
    public function verify(string $mobile, string $code): array
    {
        $key = $this->cacheKey($mobile);
        $raw = Cache::get($key);

        if (! is_array($raw) || ! isset($raw['hash'], $raw['attempts'], $raw['max_attempts'], $raw['expires_at'])) {
            return ['verified' => false, 'reason' => 'missing'];
        }

        if ((int) $raw['expires_at'] <= time()) {
            Cache::forget($key);

            return ['verified' => false, 'reason' => 'expired'];
        }

        $attempts = (int) $raw['attempts'];
        $maxAttempts = (int) $raw['max_attempts'];
        if ($attempts >= $maxAttempts) {
            return ['verified' => false, 'reason' => 'locked'];
        }

        if (! Hash::check(trim($code), (string) $raw['hash'])) {
            $raw['attempts'] = $attempts + 1;
            $remainingTtl = max(1, (int) $raw['expires_at'] - time());
            Cache::put($key, $raw, $remainingTtl);

            return ['verified' => false, 'reason' => 'invalid'];
        }

        Cache::forget($key);

        return ['verified' => true, 'reason' => null];
    }

    private function cacheKey(string $mobile): string
    {
        return 'novera:otp:'.hash('sha256', trim($mobile));
    }
}
