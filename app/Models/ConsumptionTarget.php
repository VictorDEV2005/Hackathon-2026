<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumptionTarget extends Model
{
    protected $fillable = [
        'organization_id',
        'facility_id',
        'period_month',
        'target_volume_m3',
    ];

    protected function casts(): array
    {
        return [
            'target_volume_m3' => 'decimal:2',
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