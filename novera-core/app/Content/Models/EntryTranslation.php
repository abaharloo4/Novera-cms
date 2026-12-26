<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $entry_id
 * @property int $post_type_id
 * @property string $locale
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string|null $content_html
 * @property array<string, mixed>|null $custom_fields_json
 */
final class EntryTranslation extends Model
{
    protected $fillable = [
        'entry_id',
        'post_type_id',
        'locale',
        'title',
        'slug',
        'excerpt',
        'content_html',
        'custom_fields_json',
    ];

    protected function casts(): array
    {
        return [
            'custom_fields_json' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Entry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(Entry::class);
    }
}
