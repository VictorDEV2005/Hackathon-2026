<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class EvaluationCriterion extends Model
{
    public $timestamps = false;

    protected $table = 'evaluation_criteria';

    protected $fillable = [
        'organization_id',
        'facility_id',
        'discharge_point_id',
        'parameter_code',
        'unit',
        'reference',
        'version',
        'effective_from',
        'effective_to',
        'lower_limit',
        'upper_limit',
        'is_illustrative',
        'not_applicable',
        'proximity_band',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'lower_limit' => 'float',
        'upper_limit' => 'float',
        'is_illustrative' => 'boolean',
        'not_applicable' => 'boolean',
        'proximity_band' => 'float',
    ];

    public function point(): BelongsTo
    {
        return $this->belongsTo(DischargePoint::class, 'discharge_point_id');
    }

    public function scopeActiveOn(Builder $query, Carbon $date): Builder
    {
        return $query
            ->whereDate('effective_from', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date));
    }

    public function type(): string
    {
        return match (true) {
            $this->not_applicable => 'not_applicable',
            $this->lower_limit !== null && $this->upper_limit !== null => 'range',
            $this->upper_limit !== null => 'max',
            default => 'min',
        };
    }

    public function describe(): string
    {
        return match ($this->type()) {
            'not_applicable' => 'No exigible',
            'range' => self::number($this->lower_limit) . ' a ' . self::number($this->upper_limit) . ' ' . $this->unit,
            'max' => '≤ ' . self::number($this->upper_limit) . ' ' . $this->unit,
            default => '≥ ' . self::number($this->lower_limit) . ' ' . $this->unit,
        };
    }

    public static function number(?float $value): string
    {
        return $value === null ? '—' : rtrim(rtrim(number_format($value, 3, '.', ','), '0'), '.');
    }
}
