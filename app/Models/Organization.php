<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    protected $fillable = ['name', 'slug'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    public function facilities(): HasMany
    {
        return $this->hasMany(Facility::class);
    }

    public function consumptionTargets(): HasMany
    {
        return $this->hasMany(ConsumptionTarget::class);
    }

    public function waterRates(): HasMany
    {
        return $this->hasMany(WaterRate::class);
    }
}