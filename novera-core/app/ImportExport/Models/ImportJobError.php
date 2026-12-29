<?php

declare(strict_types=1);

namespace App\ImportExport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $import_job_id
 * @property int $row_number
 * @property string $error_message
 * @property string|null $row_payload
 */
final class ImportJobError extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'import_job_id',
        'row_number',
        'error_message',
        'row_payload',
    ];

    protected function casts(): array
    {
        return [
            'row_number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ImportJob, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(ImportJob::class, 'import_job_id');
    }
}
