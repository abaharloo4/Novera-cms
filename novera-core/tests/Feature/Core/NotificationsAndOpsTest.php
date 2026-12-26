<?php

declare(strict_types=1);

use App\Core\Models\OutboxMessage;
use App\Notifications\Contracts\NotificationChannelInterface;
use App\Notifications\NotificationManager;
use App\Plugins\Domain\PluginManifest;
use App\Plugins\Registries\ExtensionRegistry;
use Illuminate\Console\Scheduling\Schedule;

it('dispatches and enqueues notifications through plugin-registered providers', function (): void {
    $registry = new ExtensionRegistry;
    $registry->registerPlugin(new PluginManifest(
        id: 'acme/sms',
        name: 'Acme SMS',
        version: '1.0.0',
        capabilities: ['core.providers.register'],
    ));

    $sent = [];
    $channel = new class($sent) implements NotificationChannelInterface
    {
        /** @param list<array{recipient: string, subject: string, body: string}> $sent */
        public function __construct(private array &$sent) {}

        public function name(): string
        {
            return 'sms';
        }

        public function send(string $recipient, string $subject, string $body, array $context = []): bool
        {
            $this->sent[] = ['recipient' => $recipient, 'subject' => $subject, 'body' => $body];

            return true;
        }
    };

    $registry->registerExtension('providers', 'notification.sms', $channel, 'acme/sms');

    $manager = new NotificationManager($registry);
    expect($manager->availableChannels())->toContain('sms');
    expect($manager->send('sms', '09120000000', 'کد تایید', '12345'))->toBeTrue();
    expect($sent)->toHaveCount(1);

    $msg = $manager->enqueue('sms', '09120000000', 'کد تایید', '12345');
    expect($msg)->toBeInstanceOf(OutboxMessage::class);
    expect($msg->event_type)->toBe('notification.send');
});

it('schedules workerless queue drain and protects /health with configured token', function (): void {
    $schedule = app(Schedule::class);
    $queueEvent = collect($schedule->events())
        ->first(static fn ($e): bool => str_contains((string) $e->command, 'queue:work --stop-when-empty'));
    expect($queueEvent)->not->toBeNull();

    config(['novera.health_token' => 'secret-health-token']);
    $this->getJson('/health')->assertForbidden();
    $this->getJson('/health', ['X-Health-Token' => 'wrong'])->assertForbidden();
    $this->getJson('/health', ['X-Health-Token' => 'secret-health-token'])->assertOk();
});
