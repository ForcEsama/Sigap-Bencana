<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalEvacuationRecord extends Model
{
    use HasFactory;

    protected $attributes = [
        'verification_status' => 'pending_review',
    ];

    protected $fillable = [
        'external_data_source_id',
        'evacuation_post_id',
        'external_record_id',
        'import_file_checksum',
        'import_location_code',
        'record_key',
        'name',
        'address',
        'description',
        'latitude',
        'longitude',
        'normalized_payload',
        'source_observed_at',
        'first_seen_at',
        'last_seen_at',
        'verification_status',
        'reviewed_at',
        'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'normalized_payload' => 'array',
            'source_observed_at' => 'datetime',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ExternalDataSource::class, 'external_data_source_id');
    }

    public function evacuationPost(): BelongsTo
    {
        return $this->belongsTo(EvacuationPost::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(EvacuationPostReview::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function revisionOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'revision_of_record_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(self::class, 'revision_of_record_id');
    }

    public function proposalTargetEvacuationPost(): BelongsTo
    {
        return $this->belongsTo(EvacuationPost::class, 'proposal_target_evacuation_post_id');
    }
}
