<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvacuationPostReview extends Model
{
    use HasFactory;

    public const DECISION_APPROVED = 'approved';

    public const DECISION_REJECTED = 'rejected';

    public const DECISION_NEEDS_REVISION = 'needs_revision';

    public const DECISION_COORDINATES_VERIFIED = 'coordinates_verified';

    protected $fillable = [
        'external_evacuation_record_id',
        'reviewer_id',
        'decision',
        'reason',
        'changes_snapshot',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'changes_snapshot' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function evacuationRecord(): BelongsTo
    {
        return $this->belongsTo(ExternalEvacuationRecord::class, 'external_evacuation_record_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
