<?php

declare(strict_types=1);

namespace App\Core\Contracts;

interface HookBusInterface
{
    /**
     * @param  callable(mixed...): void  $listener
     */
    public function addAction(string $hook, callable $listener, int $priority = 10, string $source = 'core'): void;

    public function doAction(string $hook, mixed ...$args): void;

    /**
     * @param  callable(mixed, mixed...): mixed  $listener
     */
    public function addFilter(string $hook, callable $listener, int $priority = 10, string $source = 'core'): void;

    public function applyFilters(string $hook, mixed $value, mixed ...$args): mixed;

    /**
     * @return list<array{hook: string, source: string, message: string}>
     */
    public function errors(): array;
}
