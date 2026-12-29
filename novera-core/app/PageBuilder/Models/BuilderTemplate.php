<?php

declare(strict_types=1);

namespace App\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property string $type
 * @property string $locale
 * @property int $schema_version
 * @property array<string, mixed> $json_payload
 * @property int|null $author_id
 */
final class BuilderTemplate extends Model
{
    protected $fillable = [
        'title',
        'type',
        'locale',
        'schema_version',
        'json_payload',
        'author_id',
    ];

    protected function casts(): array
    {
        return [
            'schema_version' => 'integer',
            'json_payload' => 'array',
            'author_id' => 'integer',
        ];
    }
}
