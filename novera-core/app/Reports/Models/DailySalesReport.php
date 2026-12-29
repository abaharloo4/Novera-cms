<?php

declare(strict_types=1);

namespace App\Reports\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $report_date_utc
 * @property string $jalali_date
 * @property int $orders_count
 * @property int $gross_sales
 * @property int $refund_total
 * @property int $net_sales
 */
final class DailySalesReport extends Model
{
    protected $table = 'report_daily_sales';

    protected $fillable = [
        'report_date_utc',
        'jalali_date',
        'orders_count',
        'gross_sales',
        'refund_total',
        'net_sales',
    ];

    protected function casts(): array
    {
        return [
            'orders_count' => 'integer',
            'gross_sales' => 'integer',
            'refund_total' => 'integer',
            'net_sales' => 'integer',
        ];
    }
}
