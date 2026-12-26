<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Core\Models\OutboxMessage;
use App\Notifications\Contracts\NotificationChannelInterface;
use App\Plugins\Registries\ExtensionRegistry;
use RuntimeException;

final class NotificationManager
{
    /** @var array<string, NotificationChannelInterface> */
    private array $channels = [];

    public function __construct(
        private readonly ?ExtensionRegistry $extensions = null,
    ) {}

    public function registerChannel(NotificationChannelInterface $channel): void
    {
        $this->channels[$channel->name()] = $channel;
    }

    public function channel(string $name): ?NotificationChannelInterface
    {
        if (isset($this->channels[$name])) {
            return $this->channels[$name];
        }

        if ($this->extensions !== null) {
            $provider = $this->extensions->get('providers', "notification.{$name}");
            if ($provider instanceof NotificationChannelInterface) {
                $this->channels[$name] = $provider;

                return $provider;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function availableChannels(): array
    {
        $names = array_keys($this->channels);
        if ($this->extensions !== null) {
            foreach (array_keys($this->extensions->all('providers')) as $key) {
                if (str_starts_with($key, 'notification.')) {
                    $names[] = substr($key, strlen('notification.'));
                }
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function send(string $channelName, string $recipient, string $subject, string $body, array $context = []): bool
    {
        $channel = $this->channel($channelName);
        if ($channel === null) {
            throw new RuntimeException("Notification channel [{$channelName}] is not registered.");
        }

        return $channel->send($recipient, $subject, $body, $context);
    }

    /**
     * Queue a notification reliably through the transactional Outbox.
     *
     * @param  array<string, mixed>  $context
     */
    public function enqueue(string $channelName, string $recipient, string $subject, string $body, array $context = []): OutboxMessage
    {
        return OutboxMessage::query()->create([
            'event_type' => 'notification.send',
            'aggregate_type' => 'notification',
            'aggregate_id' => $channelName,
            'payload_json' => json_encode([
                'channel' => $channelName,
                'recipient' => $recipient,
                'subject' => $subject,
                'body' => $body,
                'context' => $context,
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'status' => 'pending',
            'attempts' => 0,
            'available_at' => now('UTC'),
        ]);
    }
}
