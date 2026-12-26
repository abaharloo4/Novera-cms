<?php

declare(strict_types=1);

namespace App\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $document_id
 * @property int $version
 * @property array<string, mixed> $json_payload
 * @property int|null $author_id
 * @property string|null $label
 * @property bool $is_autosave
 */
final class BuilderRevision extends Model
{
    public const null UPDATED_AT = null;

    protected $fillable = [
        'document_id',
        'version',
        'json_payload',
        'author_id',
        'label',
        'is_autosave',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'json_payload' => 'array',
            'is_autosave' => 'boolean',
            'created_at' => 'datetime',
        ];
    }
}
