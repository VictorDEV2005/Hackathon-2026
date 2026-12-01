<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacilityArea extends Model
{
    protected $fillable = ['facility_id', 'name'];

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }
}
