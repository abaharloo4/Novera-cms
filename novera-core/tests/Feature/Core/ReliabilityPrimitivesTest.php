<?php

declare(strict_types=1);

use App\Core\Actions\IdempotencyStore;
use App\Core\Actions\OutboxPublisher;

it('executes an idempotent operation once and replays cached response', function (): void {
    $store = new IdempotencyStore;
    $executions = 0;

    $first = $store->execute('webhook.send', 'key-123', function () use (&$executions): array {
        $executions++;

        return ['status' => 'ok', 'id' => 42];
    });

    $second = $store->execute('webhook.send', 'key-123', function () use (&$executions): array {
        $executions++;

        return ['status' => 'should-not-run'];
    });

    expect($executions)->toBe(1);
    expect($first)->toBe(['status' => 'ok', 'id' => 42]);
    expect($second)->toBe($first);
});

it('records, fetches, and transitions outbox messages with retry backoff', function (): void {
    $publisher = new OutboxPublisher;

    $message = $publisher->record('content.published', ['entry_id' => 7], 'entry', '7');

    expect($publisher->fetchPending())->toHaveCount(1);

    $publisher->markFailed($message, 'timeout', maxAttempts: 2);
    $message->refresh();
    expect($message->status)->toBe('pending');
    expect($message->attempts)->toBe(1);

    $publisher->markFailed($message, 'timeout again', maxAttempts: 2);
    $message->refresh();
    expect($message->status)->toBe('failed');
    expect($message->attempts)->toBe(2);
});
