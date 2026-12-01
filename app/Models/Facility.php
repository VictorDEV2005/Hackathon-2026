<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    protected $fillable = ['name'];

    public function areas(): HasMany
    {
        return $this->hasMany(FacilityArea::class);
    }

    public function meters(): HasMany
    {
        return $this->hasMany(Meter::class);
    }
}
