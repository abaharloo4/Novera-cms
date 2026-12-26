<?php

declare(strict_types=1);

namespace App\Core\Actions;

use App\Core\Models\IdempotencyKey;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;

final class IdempotencyStore
{
    /**
     * Execute a callback at most once per (scope, key) within the TTL window.
     *
     * @template T of array<string, mixed>
     *
     * @param  callable(): T  $callback
     * @return array<string, mixed>
     */
    public function execute(string $scope, string $rawKey, callable $callback, int $ttlSeconds = 86400): array
    {
        $keyHash = hash('sha256', $rawKey);
        $now = Carbon::now('UTC');

        $existing = IdempotencyKey::query()
            ->where('scope', $scope)
            ->where('key_hash', $keyHash)
            ->first();

        if ($existing !== null && $existing->expires_at->isFuture()) {
            if ($existing->status === 'completed' && $existing->response_json !== null) {
                /** @var array<string, mixed> $decoded */
                $decoded = json_decode($existing->response_json, true, 512, JSON_THROW_ON_ERROR);

                return $decoded;
            }

            throw new \RuntimeException("Idempotent operation [{$scope}] is already in progress.");
        }

        if ($existing !== null) {
            $existing->delete();
        }

        try {
            $record = IdempotencyKey::query()->create([
                'scope' => $scope,
                'key_hash' => $keyHash,
                'status' => 'processing',
                'expires_at' => $now->copy()->addSeconds($ttlSeconds),
            ]);
        } catch (QueryException) {
            $concurrent = IdempotencyKey::query()
                ->where('scope', $scope)
                ->where('key_hash', $keyHash)
                ->firstOrFail();

            if ($concurrent->status === 'completed' && $concurrent->response_json !== null) {
                /** @var array<string, mixed> $decoded */
                $decoded = json_decode($concurrent->response_json, true, 512, JSON_THROW_ON_ERROR);

                return $decoded;
            }

            throw new \RuntimeException("Idempotent operation [{$scope}] is already in progress.");
        }

        try {
            $result = $callback();

            $record->update([
                'status' => 'completed',
                'response_json' => json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ]);

            return $result;
        } catch (\Throwable $e) {
            $record->delete();
            throw $e;
        }
    }
}
