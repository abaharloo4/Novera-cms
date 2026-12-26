<?php

declare(strict_types=1);

namespace App\Api\Domain;

final class WebhookSigner
{
    public static function sign(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);
    }

    public static function verify(
        string $payload,
        string $secret,
        int $timestamp,
        string $signature,
        ?int $now = null,
        int $toleranceSeconds = 300,
    ): bool {
        $current = $now ?? time();

        if (abs($current - $timestamp) > $toleranceSeconds) {
            return false;
        }

        $expected = self::sign($payload, $secret, $timestamp);

        return hash_equals($expected, $signature);
    }
}
