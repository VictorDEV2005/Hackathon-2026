<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    protected $fillable = [
        'meter_id', 'read_at', 'value', 'previous_value', 'consumption',
        'unit', 'source', 'notes', 'evidence_path', 'is_baseline',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'value' => 'decimal:3',
            'previous_value' => 'decimal:3',
            'consumption' => 'decimal:3',
            'is_baseline' => 'boolean',
        ];
    }

    public function meter(): BelongsTo
    {
        return $this->belongsTo(Meter::class);
    }

    /** Formato del prototipo: 4.820 (punto de miles, coma decimal). */
    public static function format(string|float|null $number): string
    {
        if ($number === null) {
            return '—';
        }

        $text = number_format((float) $number, 3, ',', '.');

        return rtrim(rtrim($text, '0'), ',');
    }
}
