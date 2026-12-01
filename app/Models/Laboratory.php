<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'organization_id',
        'name',
        'accreditation_reference',
        'accreditation_scope',
        'accreditation_until',
        'certificate_path',
    ];

    protected $casts = [
        'accreditation_until' => 'date',
    ];

    public function samples(): HasMany
    {
        return $this->hasMany(DischargeSample::class);
    }
}
