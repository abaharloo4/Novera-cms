<?php

declare(strict_types=1);

namespace App\Console\Commands\Scheduler;

use App\Api\Domain\SsrfGuard;
use App\Api\Domain\WebhookSigner;
use App\Api\Models\WebhookEndpoint;
use App\Core\Actions\OutboxPublisher;
use App\Notifications\NotificationManager;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

final class OutboxDispatchCommand extends Command
{
    protected $signature = 'novera:outbox:dispatch';

    protected $description = 'Dispatch pending outbox messages';

    public function __construct(
        private readonly OutboxPublisher $outbox,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $pending = $this->outbox->fetchPending(100);
        $count = $pending->count();

        foreach ($pending as $message) {
            try {
                /** @var mixed $decoded */
                $decoded = json_decode($message->payload_json, true);
                $payloadArray = is_array($decoded) ? $decoded : [];

                if ($message->event_type === 'webhook.deliver') {
                    /** @var array<string, mixed> $payloadArray */
                    $delivered = $this->deliverWebhook($payloadArray);
                    if (! $delivered) {
                        $this->outbox->markFailed($message, 'Webhook delivery failed.');

                        continue;
                    }
                } elseif ($message->event_type === 'notification.send') {
                    $channel = is_string($payloadArray['channel'] ?? null) ? $payloadArray['channel'] : '';
                    $recipient = is_string($payloadArray['recipient'] ?? null) ? $payloadArray['recipient'] : '';
                    $subject = is_string($payloadArray['subject'] ?? null) ? $payloadArray['subject'] : '';
                    $body = is_string($payloadArray['body'] ?? null) ? $payloadArray['body'] : '';
                    /** @var array<string, mixed> $ctx */
                    $ctx = is_array($payloadArray['context'] ?? null) ? $payloadArray['context'] : [];

                    if ($channel !== '' && $recipient !== '') {
                        $manager = app(NotificationManager::class);
                        if ($manager->channel($channel) !== null) {
                            $manager->send($channel, $recipient, $subject, $body, $ctx);
                        }
                    }
                }

                $this->outbox->markProcessed($message);
            } catch (Throwable $e) {
                $this->outbox->markFailed($message, $e->getMessage());
            }
        }

        $this->info("{$count} outbox message(s) dispatched.");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function deliverWebhook(array $payload): bool
    {
        $endpointId = is_numeric($payload['endpoint_id'] ?? null) ? (int) $payload['endpoint_id'] : 0;
        $eventName = is_string($payload['event'] ?? null) ? $payload['event'] : 'unknown';
        $endpoint = WebhookEndpoint::query()->where('id', $endpointId)->where('is_active', true)->first();

        if ($endpoint === null) {
            return true;
        }

        $deliveryId = Str::uuid()->toString();
        $body = json_encode([
            'id' => $deliveryId,
            'event' => $eventName,
            'data' => $payload['data'] ?? [],
        ], JSON_THROW_ON_ERROR);

        $httpStatus = null;
        $status = 'failed';
        $errorMessage = null;

        try {
            SsrfGuard::assertSafeUrl($endpoint->url);
            $secret = Crypt::decryptString($endpoint->secret_encrypted);
            $timestamp = time();
            $signature = WebhookSigner::sign($body, $secret, $timestamp);

            $response = Http::timeout(8)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-Novera-Event' => $eventName,
                    'X-Novera-Delivery' => $deliveryId,
                    'X-Novera-Timestamp' => (string) $timestamp,
                    'X-Novera-Signature' => $signature,
                ])
                ->withBody($body, 'application/json')
                ->post($endpoint->url);

            $httpStatus = $response->status();
            if ($response->successful()) {
                $status = 'delivered';
                $endpoint->update(['consecutive_failures' => 0]);
            } else {
                $errorMessage = "HTTP {$httpStatus}";
                $endpoint->increment('consecutive_failures');
            }
        } catch (Throwable $e) {
            $errorMessage = $e->getMessage();
            $endpoint->increment('consecutive_failures');
        }

        DB::table('webhook_deliveries')->insert([
            'webhook_endpoint_id' => $endpoint->id,
            'delivery_id' => $deliveryId,
            'event_name' => $eventName,
            'http_status' => $httpStatus,
            'status' => $status,
            'error_message' => $errorMessage,
            'delivered_at' => $status === 'delivered' ? Carbon::now('UTC') : null,
            'created_at' => Carbon::now('UTC'),
            'updated_at' => Carbon::now('UTC'),
        ]);

        return $status === 'delivered';
    }
}
