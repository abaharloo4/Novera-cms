<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $post_type_id
 * @property string $status
 * @property int|null $author_id
 * @property Carbon|null $published_at
 */
final class Entry extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'post_type_id',
        'status',
        'author_id',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PostType, $this>
     */
    public function postType(): BelongsTo
    {
        return $this->belongsTo(PostType::class);
    }

    /**
     * @return HasMany<EntryTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(EntryTranslation::class);
    }

    /**
     * @return HasMany<EntryRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(EntryRevision::class);
    }

    public function translation(string $locale = 'fa'): ?EntryTranslation
    {
        if ($this->relationLoaded('translations')) {
            /** @var EntryTranslation|null $found */
            $found = $this->translations->firstWhere('locale', $locale);

            return $found;
        }

        return $this->translations()->where('locale', $locale)->first();
    }
}
