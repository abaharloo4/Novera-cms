<?php

declare(strict_types=1);

namespace App\SeoSearch\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $document_type
 * @property string $document_id
 * @property string $locale
 * @property string $title
 * @property string $normalized_title
 * @property string $normalized_slug
 * @property string|null $normalized_body
 * @property string $url
 */
final class SearchIndexEntry extends Model
{
    protected $table = 'search_index';

    protected $fillable = [
        'document_type',
        'document_id',
        'locale',
        'title',
        'normalized_title',
        'normalized_slug',
        'normalized_body',
        'url',
    ];
}
