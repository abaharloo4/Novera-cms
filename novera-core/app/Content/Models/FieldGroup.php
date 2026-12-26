<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property array<int, string>|null $target_post_types_json
 * @property int $sort_order
 */
final class FieldGroup extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'target_post_types_json',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'target_post_types_json' => 'array',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<FieldDefinition, $this>
     */
    public function fields(): HasMany
    {
        return $this->hasMany(FieldDefinition::class)->orderBy('sort_order');
    }
}
