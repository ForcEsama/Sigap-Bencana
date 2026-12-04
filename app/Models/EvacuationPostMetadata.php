<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvacuationPostMetadata extends Model
{
    use HasFactory;

    protected $fillable = [
        'evacuation_post_id',
        'district_code',
        'district_name',
        'province_name',
        'source_name',
        'source_url',
        'source_document',
        'source_page',
    ];

    public function evacuationPost(): BelongsTo
    {
        return $this->belongsTo(EvacuationPost::class);
    }
}
