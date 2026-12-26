<?php

declare(strict_types=1);

namespace App\Content\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $entry_id
 * @property string $locale
 * @property string $field_key
 * @property string|null $value_string
 * @property string|null $value_number
 */
final class EntryMetaIndex extends Model
{
    public $timestamps = false;

    protected $table = 'entry_meta_index';

    protected $fillable = [
        'entry_id',
        'locale',
        'field_key',
        'value_string',
        'value_number',
    ];
}
