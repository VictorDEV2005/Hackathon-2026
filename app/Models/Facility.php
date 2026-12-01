<?php

namespace App\Models;

use App\Support\CurrentOrganization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    protected $fillable = ['name', 'organization_id'];

    /** Solo instalaciones de la organización actual. */
    public function scopeVisible(Builder $query): void
    {
        $organizationId = CurrentOrganization::id();

        $organizationId === null
            ? $query->whereRaw('1 = 0')
            : $query->where('facilities.organization_id', $organizationId);
    }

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
}
