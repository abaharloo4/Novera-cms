<?php

declare(strict_types=1);

namespace App\ImportExport\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $type
 * @property string $source_name
 * @property string $status
 * @property int $total_rows
 * @property int $created_count
 * @property int $updated_count
 * @property int $error_count
 * @property int|null $author_id
 */
final class ImportJob extends Model
{
    protected $fillable = [
        'type',
        'source_name',
        'status',
        'total_rows',
        'created_count',
        'updated_count',
        'error_count',
        'author_id',
    ];

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'created_count' => 'integer',
            'updated_count' => 'integer',
            'error_count' => 'integer',
        ];
    }

    /**
     * @return HasMany<ImportJobError, $this>
     */
    public function errors(): HasMany
    {
        return $this->hasMany(ImportJobError::class, 'import_job_id');
    }
}
