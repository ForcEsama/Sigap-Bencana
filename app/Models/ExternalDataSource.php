<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExternalDataSource extends Model
{
    use HasFactory;

    public const MANUAL_ADMIN_SLUG = 'sigap-manual-admin';

    protected $fillable = [
        'name',
        'slug',
        'source_type',
        'provider_name',
        'base_url',
        'attribution',
        'license_name',
        'owner_name',
        'is_active',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'config' => 'array',
        ];
    }

    public function evacuationRecords(): HasMany
    {
        return $this->hasMany(ExternalEvacuationRecord::class);
    }

    public function syncRuns(): HasMany
    {
        return $this->hasMany(ExternalDataSyncRun::class);
    }
}
