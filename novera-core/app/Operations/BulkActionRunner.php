<?php

declare(strict_types=1);

namespace App\Operations;

use Throwable;

final class BulkActionRunner
{
    /**
     * Execute an operation across many record IDs without stopping on single-item failures.
     *
     * @param  list<int|string>  $ids
     * @param  callable(int|string): void  $handler
     * @return array{succeeded: list<int|string>, failed: list<array{id: int|string, error: string}>}
     */
    public function run(array $ids, callable $handler): array
    {
        $succeeded = [];
        $failed = [];

        foreach ($ids as $id) {
            try {
                $handler($id);
                $succeeded[] = $id;
            } catch (Throwable $e) {
                $failed[] = [
                    'id' => $id,
                    'error' => $e->getMessage(),
                ];
            }
        }

        return [
            'succeeded' => $succeeded,
            'failed' => $failed,
        ];
    }
}
