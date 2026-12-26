<?php

declare(strict_types=1);

namespace App\PageBuilder\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string|null $documentable_type
 * @property string|null $documentable_id
 * @property string $doc_type
 * @property string $locale
 * @property string $title
 * @property string|null $slug
 * @property int $schema_version
 * @property int|null $active_revision_id
 * @property int|null $published_revision_id
 * @property string $status
 */
final class BuilderDocument extends Model
{
    protected $fillable = [
        'documentable_type',
        'documentable_id',
        'doc_type',
        'locale',
        'title',
        'slug',
        'schema_version',
        'active_revision_id',
        'published_revision_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'schema_version' => 'integer',
            'active_revision_id' => 'integer',
            'published_revision_id' => 'integer',
        ];
    }

    /**
     * @return HasMany<BuilderRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(BuilderRevision::class, 'document_id');
    }
}
