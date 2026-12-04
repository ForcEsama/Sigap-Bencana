<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Guarded(['*'])]
class EvacuationPostOperationalEvent extends Model
{
    public const ACTION_STATUS_CHANGED = 'status_changed';

    public const ACTION_OCCUPANCY_CHANGED = 'occupancy_changed';

    public const ACTION_CAPACITY_CHANGED = 'capacity_changed';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'before_values' => 'array',
            'after_values' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('Evacuation operational events are append-only.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Evacuation operational events are append-only.');
        });
    }

    public function evacuationPost(): BelongsTo
    {
        return $this->belongsTo(EvacuationPost::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function sourceProposal(): BelongsTo
    {
        return $this->belongsTo(ExternalEvacuationRecord::class, 'source_proposal_record_id');
    }
}
