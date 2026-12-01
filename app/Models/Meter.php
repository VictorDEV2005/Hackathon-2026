<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Meter extends Model
{
    public const STALE_AFTER_DAYS = 7;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'code', 'name', 'facility_id', 'facility_area_id',
        'type', 'unit', 'capture_method', 'status',
    ];

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /** Solo medidores de instalaciones de la organización actual. */
    public function scopeVisible(Builder $query): void
    {
        $query->whereIn('meters.facility_id', Facility::query()->visible()->select('facilities.id'));
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('meters.status', self::STATUS_ACTIVE);
    }

    /**
     * Opciones del modal "Registrar lectura": medidores activos con instalación, área y lectura anterior.
     * Con medidores ya cargados (facility, area, latestReading) no consulta; sin ellos usa una sola consulta.
     *
     * @param  Collection<int, Meter>|null  $loaded
     * @return Collection<int, array{code: string, facility: string, area: ?string, unit: string, previous: mixed}>
     */
    public static function dialogOptions(?Collection $loaded = null): Collection
    {
        if ($loaded !== null) {
            return $loaded->filter->isActive()->map(fn (Meter $meter) => [
                'code' => $meter->code,
                'facility' => $meter->facility->name,
                'area' => $meter->area?->name,
                'unit' => $meter->unitLabel(),
                'previous' => $meter->latestReading?->value,
            ])->values();
        }

        return static::query()->visible()->active()
            ->join('facilities', 'facilities.id', '=', 'meters.facility_id')
            ->leftJoin('facility_areas', 'facility_areas.id', '=', 'meters.facility_area_id')
            ->orderBy('meters.code')
            ->select('meters.code', 'meters.unit', 'facilities.name as facility', 'facility_areas.name as area')
            ->selectSub(
                MeterReading::query()->select('value')->whereColumn('meter_readings.meter_id', 'meters.id')->orderByDesc('read_at')->limit(1),
                'previous',
            )
            ->toBase()->get()
            ->map(fn (\stdClass $row) => [
                'code' => $row->code,
                'facility' => $row->facility,
                'area' => $row->area,
                'unit' => $row->unit === 'm3' ? 'm³' : $row->unit,
                'previous' => $row->previous,
            ]);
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

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isStale(): bool
    {
        $last = $this->latestReading?->read_at;

        return $last === null || $last->lt(now()->subDays(self::STALE_AFTER_DAYS));
    }
}
