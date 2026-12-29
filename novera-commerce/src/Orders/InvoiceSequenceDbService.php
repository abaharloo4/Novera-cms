<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders;

use Illuminate\Support\Facades\DB;
use Novera\Commerce\Orders\Models\InvoiceSequence;

final class InvoiceSequenceDbService
{
    public function next(string $series, int $jalaliYear): string
    {
        return DB::transaction(function () use ($series, $jalaliYear): string {
            $row = InvoiceSequence::query()
                ->where('series', $series)
                ->where('jalali_year', $jalaliYear)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                $row = InvoiceSequence::query()->create([
                    'series' => $series,
                    'jalali_year' => $jalaliYear,
                    'last_number' => 0,
                ]);
                $row = InvoiceSequence::query()->whereKey($row->id)->lockForUpdate()->firstOrFail();
            }

            $nextNumber = ((int) $row->last_number) + 1;
            $row->last_number = $nextNumber;
            $row->save();

            return sprintf('%s-%d-%06d', $series, $jalaliYear, $nextNumber);
        });
    }
}
