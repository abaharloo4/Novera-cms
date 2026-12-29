<?php

declare(strict_types=1);

namespace App\Api;

final class WebhookSignatureService
{
    public const int DEFAULT_TOLERANCE_SECONDS = 300;

    public function sign(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
    }

    public function verify(
        string $payload,
        string $secret,
        int $timestamp,
        string $signature,
        ?int $now = null,
        int $toleranceSeconds = self::DEFAULT_TOLERANCE_SECONDS,
    ): bool {
        $currentTime = $now ?? time();
        if (abs($currentTime - $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = $this->sign($payload, $secret, $timestamp);

        return hash_equals($expected, $signature);
    }
}
