<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EarlyWarningAffectedDistrict extends Model
{
    protected $fillable = [
        'early_warning_id',
        'district_code',
        'district_name',
        'province_name',
    ];

    public function warning(): BelongsTo
    {
        return $this->belongsTo(EarlyWarning::class, 'early_warning_id');
    }
}
