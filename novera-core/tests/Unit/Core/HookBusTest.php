<?php

declare(strict_types=1);

use App\Core\Domain\HookBus;

it('executes actions in priority order and isolates failing listeners', function (): void {
    $bus = new HookBus;
    $trace = [];

    $bus->addAction('content.published', function () use (&$trace): void {
        $trace[] = 'late';
    }, priority: 20);

    $bus->addAction('content.published', function (): void {
        throw new RuntimeException('broken plugin');
    }, priority: 10, source: 'vendor/broken-plugin');

    $bus->addAction('content.published', function () use (&$trace): void {
        $trace[] = 'early';
    }, priority: 5);

    $bus->doAction('content.published');

    expect($trace)->toBe(['early', 'late']);
    expect($bus->errors())->toHaveCount(1);
    expect($bus->errors()[0])->toMatchArray([
        'hook' => 'content.published',
        'source' => 'vendor/broken-plugin',
        'message' => 'broken plugin',
    ]);
});

it('applies filters in priority order and preserves value when a listener throws', function (): void {
    $bus = new HookBus;

    $bus->addFilter('page.title', fn (string $title): string => $title.' | Novera', priority: 20);
    $bus->addFilter('page.title', function (): never {
        throw new RuntimeException('filter crash');
    }, priority: 15, source: 'vendor/bad-seo');
    $bus->addFilter('page.title', fn (string $title): string => trim($title), priority: 5);

    $result = $bus->applyFilters('page.title', '  سلام دنیا  ');

    expect($result)->toBe('سلام دنیا | Novera');
    expect($bus->errors())->toHaveCount(1);
});
