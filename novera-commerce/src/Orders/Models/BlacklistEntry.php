<?php

declare(strict_types=1);

namespace Novera\Commerce\Orders\Models;

use Illuminate\Database\Eloquent\Model;

final class BlacklistEntry extends Model
{
    protected $table = 'commerce_blacklist_entries';

    /** @var list<string> */
    protected $fillable = [
        'type',
        'value',
        'reason',
        'expires_at',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'expires_at' => 'datetime',
    ];
}
