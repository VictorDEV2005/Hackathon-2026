<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SampleResult extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'facility_id',
        'discharge_point_id',
        'sample_id',
        'criterion_id',
        'parameter_code',
        'unit',
        'measured_value',
        'analysis_method',
        'evaluation_status',
    ];

    protected $casts = [
        'measured_value' => 'float',
    ];

    public function sample(): BelongsTo
    {
        return $this->belongsTo(DischargeSample::class, 'sample_id');
    }

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(EvaluationCriterion::class, 'criterion_id');
    }

    public function point(): BelongsTo
    {
        return $this->belongsTo(DischargePoint::class, 'discharge_point_id');
    }
}
