<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExternalDataSyncRun extends Model
{
    use HasFactory;

    public const STATUS_RUNNING = 'running';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'external_data_source_id',
        'run_uuid',
        'status',
        'started_at',
        'finished_at',
        'records_fetched',
        'records_created',
        'records_unchanged',
        'records_conflicted',
        'records_rejected',
        'error_code',
        'summary',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'summary' => 'array',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ExternalDataSource::class, 'external_data_source_id');
    }
}
