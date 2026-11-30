<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Meter extends Model
{
    protected $fillable = [
        'facility_id',
        'facility_area_id',
        'code',
        'name',
        'type',
        'unit',
        'status',
        'capture_method',
    ];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(FacilityArea::class, 'facility_area_id');
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }
}