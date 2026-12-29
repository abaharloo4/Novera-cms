<?php

declare(strict_types=1);

namespace App\PageBuilder\Actions;

use Illuminate\Support\Facades\Cache;

final class EditLockService
{
    public const int DEFAULT_TTL_SECONDS = 90;

    /**
     * @return array{acquired: bool, holder: array{user_id: int, user_name: string, expires_at: int}}
     */
    public function acquire(int $documentId, int $userId, string $userName, int $ttlSeconds = self::DEFAULT_TTL_SECONDS): array
    {
        $existing = $this->currentHolder($documentId);
        if ($existing !== null && $existing['user_id'] !== $userId) {
            return ['acquired' => false, 'holder' => $existing];
        }

        $holder = [
            'user_id' => $userId,
            'user_name' => $userName,
            'expires_at' => time() + $ttlSeconds,
        ];
        Cache::put($this->cacheKey($documentId), $holder, $ttlSeconds);

        return ['acquired' => true, 'holder' => $holder];
    }

    /**
     * @return array{acquired: bool, holder: array{user_id: int, user_name: string, expires_at: int}}
     */
    public function heartbeat(int $documentId, int $userId, string $userName, int $ttlSeconds = self::DEFAULT_TTL_SECONDS): array
    {
        return $this->acquire($documentId, $userId, $userName, $ttlSeconds);
    }

    /**
     * @return array{acquired: bool, holder: array{user_id: int, user_name: string, expires_at: int}}
     */
    public function takeOver(int $documentId, int $userId, string $userName, int $ttlSeconds = self::DEFAULT_TTL_SECONDS): array
    {
        $holder = [
            'user_id' => $userId,
            'user_name' => $userName,
            'expires_at' => time() + $ttlSeconds,
        ];
        Cache::put($this->cacheKey($documentId), $holder, $ttlSeconds);

        return ['acquired' => true, 'holder' => $holder];
    }

    public function release(int $documentId, int $userId): void
    {
        $existing = $this->currentHolder($documentId);
        if ($existing !== null && $existing['user_id'] === $userId) {
            Cache::forget($this->cacheKey($documentId));
        }
    }

    /**
     * @return array{user_id: int, user_name: string, expires_at: int}|null
     */
    public function currentHolder(int $documentId): ?array
    {
        $raw = Cache::get($this->cacheKey($documentId));
        if (! is_array($raw) || ! isset($raw['user_id'], $raw['user_name'], $raw['expires_at'])) {
            return null;
        }

        if ((int) $raw['expires_at'] <= time()) {
            Cache::forget($this->cacheKey($documentId));

            return null;
        }

        return [
            'user_id' => (int) $raw['user_id'],
            'user_name' => (string) $raw['user_name'],
            'expires_at' => (int) $raw['expires_at'],
        ];
    }

    private function cacheKey(int $documentId): string
    {
        return "novera:pb:lock:{$documentId}";
    }
}
