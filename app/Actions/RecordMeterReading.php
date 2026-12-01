<?php

namespace App\Actions;

use App\Models\Meter;
use App\Models\MeterReading;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordMeterReading
{
    /**
     * Guarda una lectura acumulativa y calcula el consumo contra la lectura anterior.
     * La primera lectura queda como línea base, sin consumo.
     *
     * @throws ValidationException si la fecha no avanza o el valor disminuye.
     */
    public function handle(
        Meter $meter,
        CarbonInterface $readAt,
        string|float $value,
        ?string $notes = null,
        ?string $evidencePath = null,
    ): MeterReading {
        return DB::transaction(function () use ($meter, $readAt, $value, $notes, $evidencePath) {
            // Serializa las capturas del mismo medidor (PostgreSQL).
            Meter::query()->whereKey($meter->id)->lockForUpdate()->first();

            $previous = $meter->readings()->orderByDesc('read_at')->first();

            if ($previous && $readAt->lte($previous->read_at)) {
                throw ValidationException::withMessages([
                    'read_at' => 'La fecha debe ser posterior a la última lectura ('
                        .$previous->read_at->format('d/m/Y H:i').').',
                ]);
            }

            if ($previous && bccomp((string) $value, (string) $previous->value, 3) < 0) {
                throw ValidationException::withMessages([
                    'value' => 'La lectura es menor a la anterior ('.MeterReading::format($previous->value)
                        .' '.$meter->unitLabel().'). Revisa si hubo reinicio, sustitución o error de captura.',
                ]);
            }

            return $meter->readings()->create([
                'read_at' => $readAt,
                'value' => $value,
                'previous_value' => $previous?->value,
                'consumption' => $previous ? bcsub((string) $value, (string) $previous->value, 3) : null,
                'unit' => $meter->unit,
                'source' => $meter->capture_method,
                'notes' => $notes,
                'evidence_path' => $evidencePath,
                'is_baseline' => $previous === null,
            ]);
        });
    }
}
