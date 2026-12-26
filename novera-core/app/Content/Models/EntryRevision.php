<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $entry_id
 * @property string $locale
 * @property int $version
 * @property array<string, mixed> $snapshot_json
 * @property int|null $author_id
 */
final class EntryRevision extends Model
{
    public const null UPDATED_AT = null;

    protected $fillable = [
        'entry_id',
        'locale',
        'version',
        'snapshot_json',
        'author_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'snapshot_json' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
