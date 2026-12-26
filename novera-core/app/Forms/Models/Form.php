<?php

declare(strict_types=1);

namespace App\Forms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property list<array{name: string, label?: string, type?: string, required?: bool}> $fields_json
 * @property string|null $notify_email
 * @property string $success_message
 * @property bool $is_active
 */
final class Form extends Model
{
    protected $fillable = [
        'slug',
        'title',
        'fields_json',
        'notify_email',
        'success_message',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'fields_json' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }
}
