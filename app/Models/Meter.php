<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Meter extends Model
{
    public const STALE_AFTER_DAYS = 7;

    protected $fillable = [
        'code', 'name', 'facility_id', 'facility_area_id',
        'type', 'unit', 'capture_method', 'status',
    ];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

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

    public function latestReading(): HasOne
    {
        return $this->hasOne(MeterReading::class)->latestOfMany('read_at');
    }

    public function unitLabel(): string
    {
        return $this->unit === 'm3' ? 'm³' : $this->unit;
    }

    public function isStale(): bool
    {
        $last = $this->latestReading?->read_at;

        return $last === null || $last->lt(now()->subDays(self::STALE_AFTER_DAYS));
    }
}
