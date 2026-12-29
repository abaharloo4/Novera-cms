<?php

declare(strict_types=1);

namespace App\ImportExport;

use Throwable;

final class ChunkedImporterService
{
    /**
     * Process rows in idempotent chunks with create/update tracking and per-row error capture.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  callable(array<string, mixed>, string): void  $handler
     * @return array{created: int, updated: int, errors: list<array{row: int, error: string}>}
     */
    public function process(array $rows, string $keyField, callable $handler, int $chunkSize = 100): array
    {
        $created = 0;
        $updated = 0;
        $errors = [];
        /** @var array<string, bool> $knownKeys */
        $knownKeys = [];
        $safeChunk = max(1, $chunkSize);
        $rowNumber = 0;

        foreach (array_chunk($rows, $safeChunk) as $chunk) {
            foreach ($chunk as $row) {
                $rowNumber++;
                $keyVal = is_scalar($row[$keyField] ?? null) ? trim((string) $row[$keyField]) : '';
                $mode = ($keyVal !== '' && isset($knownKeys[$keyVal])) ? 'update' : 'create';

                try {
                    $handler($row, $mode);
                    if ($keyVal !== '') {
                        $knownKeys[$keyVal] = true;
                    }
                    if ($mode === 'update') {
                        $updated++;
                    } else {
                        $created++;
                    }
                } catch (Throwable $e) {
                    $errors[] = [
                        'row' => $rowNumber,
                        'error' => $e->getMessage(),
                    ];
                }
            }
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }
}
