<?php

declare(strict_types=1);

namespace App\Support\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $ticket_number
 * @property string $subject
 * @property string $category
 * @property string $priority
 * @property string $status
 * @property int|null $user_id
 * @property int|null $assigned_to
 * @property string|null $guest_email
 * @property string|null $guest_token_hash
 */
final class SupportTicket extends Model
{
    protected $fillable = [
        'ticket_number',
        'subject',
        'category',
        'priority',
        'status',
        'user_id',
        'assigned_to',
        'guest_email',
        'guest_token_hash',
        'sla_due_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'sla_due_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<SupportTicketMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportTicketMessage::class, 'ticket_id');
    }
}
