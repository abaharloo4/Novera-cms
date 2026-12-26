<?php

declare(strict_types=1);

namespace App\Core\Domain;

use App\Core\Contracts\HookBusInterface;
use Psr\Log\LoggerInterface;
use Throwable;

final class HookBus implements HookBusInterface
{
    /** @var array<string, list<array{priority: int, sequence: int, source: string, listener: callable}>> */
    private array $actions = [];

    /** @var array<string, list<array{priority: int, sequence: int, source: string, listener: callable}>> */
    private array $filters = [];

    /** @var list<array{hook: string, source: string, message: string}> */
    private array $errors = [];

    private int $sequence = 0;

    public function __construct(
        private readonly ?LoggerInterface $logger = null,
    ) {}

    public function addAction(string $hook, callable $listener, int $priority = 10, string $source = 'core'): void
    {
        $this->actions[$hook][] = [
            'priority' => $priority,
            'sequence' => ++$this->sequence,
            'source' => $source,
            'listener' => $listener,
        ];
    }

    public function doAction(string $hook, mixed ...$args): void
    {
        foreach ($this->sortedListeners($this->actions[$hook] ?? []) as $entry) {
            try {
                ($entry['listener'])(...$args);
            } catch (Throwable $e) {
                $this->recordError($hook, $entry['source'], $e);
            }
        }
    }

    public function addFilter(string $hook, callable $listener, int $priority = 10, string $source = 'core'): void
    {
        $this->filters[$hook][] = [
            'priority' => $priority,
            'sequence' => ++$this->sequence,
            'source' => $source,
            'listener' => $listener,
        ];
    }

    public function applyFilters(string $hook, mixed $value, mixed ...$args): mixed
    {
        $current = $value;

        foreach ($this->sortedListeners($this->filters[$hook] ?? []) as $entry) {
            try {
                $current = ($entry['listener'])($current, ...$args);
            } catch (Throwable $e) {
                $this->recordError($hook, $entry['source'], $e);
            }
        }

        return $current;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @param  list<array{priority: int, sequence: int, source: string, listener: callable}>  $entries
     * @return list<array{priority: int, sequence: int, source: string, listener: callable}>
     */
    private function sortedListeners(array $entries): array
    {
        usort(
            $entries,
            static fn (array $a, array $b): int => $a['priority'] <=> $b['priority'] ?: $a['sequence'] <=> $b['sequence'],
        );

        return $entries;
    }

    private function recordError(string $hook, string $source, Throwable $e): void
    {
        $this->errors[] = [
            'hook' => $hook,
            'source' => $source,
            'message' => $e->getMessage(),
        ];

        $this->logger?->error('Hook listener failed', [
            'hook' => $hook,
            'source' => $source,
            'exception' => $e->getMessage(),
        ]);
    }
}
