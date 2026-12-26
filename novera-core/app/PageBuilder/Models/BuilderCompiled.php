<?php

declare(strict_types=1);

namespace App\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $document_id
 * @property string $locale
 * @property string $compiled_html
 * @property string $compiled_css
 * @property array<string, mixed>|null $dynamic_slots_json
 * @property string $content_hash
 */
final class BuilderCompiled extends Model
{
    protected $table = 'builder_compiled';

    protected $fillable = [
        'document_id',
        'locale',
        'compiled_html',
        'compiled_css',
        'dynamic_slots_json',
        'content_hash',
        'compiled_at',
    ];

    protected function casts(): array
    {
        return [
            'dynamic_slots_json' => 'array',
            'compiled_at' => 'datetime',
        ];
    }
}
