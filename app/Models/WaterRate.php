<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WaterRate extends Model
{
    protected $fillable = [
        'organization_id',
        'facility_id',
        'rate_per_m3',
        'currency',
        'valid_from',
        'valid_to',
    ];

    protected function casts(): array
    {
        return [
            'rate_per_m3' => 'decimal:2',
            'valid_from' => 'date',
            'valid_to' => 'date',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }
}