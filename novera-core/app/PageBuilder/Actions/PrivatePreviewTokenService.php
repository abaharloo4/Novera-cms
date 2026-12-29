<?php

declare(strict_types=1);

namespace App\PageBuilder\Actions;

final class PrivatePreviewTokenService
{
    public function __construct(
        private readonly string $secret,
    ) {}

    public function generate(int $documentId, int $ttlSeconds = 3600): string
    {
        $expiresAt = time() + $ttlSeconds;
        $payload = "{$documentId}.{$expiresAt}";
        $sig = hash_hmac('sha256', $payload, $this->secret);

        return "{$expiresAt}.{$sig}";
    }

    public function verify(int $documentId, string $token): bool
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2 || ! ctype_digit($parts[0])) {
            return false;
        }

        $expiresAt = (int) $parts[0];
        if ($expiresAt <= time()) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$documentId}.{$expiresAt}", $this->secret);

        return hash_equals($expected, $parts[1]);
    }
}
