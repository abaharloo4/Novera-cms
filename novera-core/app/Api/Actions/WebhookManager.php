<?php

declare(strict_types=1);

namespace App\Api\Actions;

use App\Api\Domain\SsrfGuard;
use App\Api\Models\WebhookEndpoint;
use App\Core\Actions\OutboxPublisher;
use Illuminate\Support\Facades\Crypt;

final class WebhookManager
{
    public function __construct(
        private readonly OutboxPublisher $outbox,
    ) {}

    /**
     * @param  list<string>  $events
     */
    public function register(string $url, array $events, string $secret): WebhookEndpoint
    {
        SsrfGuard::assertSafeUrl($url);

        return WebhookEndpoint::query()->create([
            'url' => $url,
            'events_json' => $events,
            'secret_encrypted' => Crypt::encryptString($secret),
            'is_active' => true,
            'consecutive_failures' => 0,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function queueEvent(string $eventName, array $payload): int
    {
        $endpoints = WebhookEndpoint::query()->where('is_active', true)->get();
        $queued = 0;

        foreach ($endpoints as $endpoint) {
            if (! in_array($eventName, $endpoint->events_json, true) && ! in_array('*', $endpoint->events_json, true)) {
                continue;
            }

            $this->outbox->record(
                eventType: 'webhook.deliver',
                payload: [
                    'endpoint_id' => $endpoint->id,
                    'event' => $eventName,
                    'data' => $payload,
                ],
                aggregateType: 'webhook_endpoint',
                aggregateId: (string) $endpoint->id,
            );

            $queued++;
        }

        return $queued;
    }
}
