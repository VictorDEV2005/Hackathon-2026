<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DischargeSample extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'facility_id',
        'discharge_point_id',
        'laboratory_id',
        'scheduled_at',
        'sampled_at',
        'reported_volume_m3',
        'evidence_path',
        'notes',
        'analysis_requested',
        'source_name',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sampled_at' => 'datetime',
        'reported_volume_m3' => 'float',
    ];

    public function point(): BelongsTo
    {
        return $this->belongsTo(DischargePoint::class, 'discharge_point_id');
    }

    public function laboratory(): BelongsTo
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(SampleResult::class, 'sample_id');
    }
}
