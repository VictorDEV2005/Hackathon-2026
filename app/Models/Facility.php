<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Facility extends Model
{
    protected $fillable = [
        'organization_id',
        'name',
        'type',
        'location',
        'responsible_name',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function areas(): HasMany
    {
        return $this->hasMany(FacilityArea::class);
    }

    public function meters(): HasMany
    {
        return $this->hasMany(Meter::class);
    }

    public function readings(): HasManyThrough
    {
        return $this->hasManyThrough(MeterReading::class, Meter::class);
    }
}