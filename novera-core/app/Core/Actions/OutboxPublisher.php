<?php

declare(strict_types=1);

namespace App\Core\Actions;

use App\Core\Models\OutboxMessage;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

final class OutboxPublisher
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function record(
        string $eventType,
        array $payload,
        ?string $aggregateType = null,
        ?string $aggregateId = null,
        ?Carbon $availableAt = null,
    ): OutboxMessage {
        return OutboxMessage::query()->create([
            'event_type' => $eventType,
            'aggregate_type' => $aggregateType,
            'aggregate_id' => $aggregateId,
            'payload_json' => json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => $availableAt ?? Carbon::now('UTC'),
        ]);
    }

    /**
     * @return Collection<int, OutboxMessage>
     */
    public function fetchPending(int $limit = 50): Collection
    {
        return OutboxMessage::query()
            ->where('status', 'pending')
            ->where('available_at', '<=', Carbon::now('UTC'))
            ->orderBy('id')
            ->limit($limit)
            ->get();
    }

    public function markProcessed(OutboxMessage $message): void
    {
        $message->update([
            'status' => 'processed',
            'processed_at' => Carbon::now('UTC'),
            'last_error' => null,
        ]);
    }

    public function markFailed(OutboxMessage $message, string $error, int $maxAttempts = 5): void
    {
        $attempts = $message->attempts + 1;
        $isDeadLetter = $attempts >= $maxAttempts;
        $backoffSeconds = (int) min(3600, 30 * (2 ** ($attempts - 1)));

        $message->update([
            'attempts' => $attempts,
            'status' => $isDeadLetter ? 'failed' : 'pending',
            'available_at' => Carbon::now('UTC')->addSeconds($backoffSeconds),
            'last_error' => $error,
        ]);
    }
}
