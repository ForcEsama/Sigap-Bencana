<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

class EvacuationPost extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category',
        'description',
        'address',
        'latitude',
        'longitude',
        'capacity',
        'current_occupancy',
        'facilities',
        'contact_person',
        'contact_phone',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'capacity' => 'integer',
            'current_occupancy' => 'integer',
        ];
    }

    public function metadata(): HasOne
    {
        return $this->hasOne(EvacuationPostMetadata::class);
    }

    public function externalRecords(): HasMany
    {
        return $this->hasMany(ExternalEvacuationRecord::class);
    }

    public function proposalRecords(): HasMany
    {
        return $this->hasMany(ExternalEvacuationRecord::class, 'proposal_target_evacuation_post_id');
    }

    public function operationalEvents(): HasMany
    {
        return $this->hasMany(EvacuationPostOperationalEvent::class);
    }

    public function scopeVerifiedForPublic(Builder $query): Builder
    {
        if (! Schema::hasTable('external_evacuation_records')
            || ! Schema::hasColumn('external_evacuation_records', 'evacuation_post_id')
            || ! Schema::hasColumn('external_evacuation_records', 'verification_status')) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('externalRecords', function (Builder $records): void {
            $records->where('verification_status', 'verified');
        });
    }

    public function scopePubliclyAvailable(Builder $query): Builder
    {
        return $query
            ->where('status', '<>', 'inactive')
            ->verifiedForPublic();
    }
}
