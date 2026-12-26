<?php

declare(strict_types=1);

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * @property int $id
 * @property string|null $actor_type
 * @property string|null $actor_id
 * @property string $action
 * @property string|null $entity_type
 * @property string|null $entity_id
 * @property string|null $before_json
 * @property string|null $after_json
 * @property string|null $ip_address
 * @property string|null $user_agent
 */
final class AuditLog extends Model
{
    public const null UPDATED_AT = null;

    protected $table = 'audit_logs';

    protected $fillable = [
        'actor_type',
        'actor_id',
        'action',
        'entity_type',
        'entity_id',
        'before_json',
        'after_json',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected static function booted(): void
    {
        self::updating(static function (): never {
            throw new LogicException('Audit logs are append-only and cannot be updated.');
        });

        self::deleting(static function (): never {
            throw new LogicException('Audit logs are append-only and cannot be deleted.');
        });
    }
}
