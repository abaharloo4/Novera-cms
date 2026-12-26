<?php

declare(strict_types=1);

namespace App\Cloud\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $order_number
 * @property string $plan_slug
 * @property string $customer_name
 * @property string $customer_email
 * @property string|null $domain
 * @property int $amount_toman
 * @property string $gateway
 * @property string $status
 * @property string|null $gateway_ref
 * @property int|null $cloud_license_id
 * @property Carbon|null $paid_at
 */
final class CloudOrder extends Model
{
    protected $fillable = [
        'order_number',
        'plan_slug',
        'customer_name',
        'customer_email',
        'domain',
        'amount_toman',
        'gateway',
        'status',
        'gateway_ref',
        'cloud_license_id',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_toman' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<CloudLicense, $this>
     */
    public function license(): BelongsTo
    {
        return $this->belongsTo(CloudLicense::class, 'cloud_license_id');
    }
}
