<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DischargePoint extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'facility_id',
        'code',
        'name',
        'destination',
        'parameters',
        'reported_volume_m3',
    ];

    protected $casts = [
        'parameters' => 'array',
        'reported_volume_m3' => 'float',
    ];

    public function samples(): HasMany
    {
        return $this->hasMany(DischargeSample::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(SampleResult::class);
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(EvaluationCriterion::class);
    }
}
