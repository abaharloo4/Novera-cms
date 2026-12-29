<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders\Models;

use Illuminate\Database\Eloquent\Model;

final class InvoiceSequence extends Model
{
    protected $table = 'commerce_invoice_sequences';

    /** @var list<string> */
    protected $fillable = [
        'series',
        'jalali_year',
        'last_number',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'jalali_year' => 'integer',
        'last_number' => 'integer',
    ];
}
