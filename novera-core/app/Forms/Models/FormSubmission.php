<?php

declare(strict_types=1);

namespace App\Forms\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $form_id
 * @property array<string, mixed> $payload_json
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property bool $is_read
 * @property Carbon|null $created_at
 */
final class FormSubmission extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'form_id',
        'payload_json',
        'ip_address',
        'user_agent',
        'is_read',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'is_read' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }
}
