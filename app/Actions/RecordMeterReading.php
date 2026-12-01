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
     * La primera lectura, o una nueva línea base (reinicio o sustitución del medidor),
     * no calcula consumo: la captura ordinaria nunca reinterpreta una disminución como consumo.
     *
     * @throws ValidationException si el medidor está inactivo, la fecha no avanza
     *                             o el valor disminuye sin ser una nueva línea base.
     */
    public function handle(
        Meter $meter,
        CarbonInterface $readAt,
        string|float $value,
        ?string $notes = null,
        ?string $evidencePath = null,
        bool $newBaseline = false,
    ): MeterReading {
        return DB::transaction(function () use ($meter, $readAt, $value, $notes, $evidencePath, $newBaseline) {
            // Serializa las capturas del mismo medidor (PostgreSQL) y relee su estado.
            $locked = Meter::query()->whereKey($meter->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                throw ValidationException::withMessages(['meter' => 'El medidor está inactivo y no admite lecturas.']);
            }

            $previous = $locked->readings()->orderByDesc('read_at')->first();

            if ($previous && $readAt->lte($previous->read_at)) {
                throw ValidationException::withMessages([
                    'read_at' => 'La fecha debe ser posterior a la última lectura ('
                        .$previous->local_read_at->format('d/m/Y H:i').').',
                ]);
            }

            if (! $newBaseline && $previous && bccomp((string) $value, (string) $previous->value, 3) < 0) {
                throw ValidationException::withMessages([
                    'value' => 'La lectura es menor a la anterior ('.MeterReading::format($previous->value)
                        .' '.$locked->unitLabel().'). Revisa si hubo reinicio, sustitución o error de captura.',
                ]);
            }

            $isBaseline = $newBaseline || $previous === null;

            return $locked->readings()->create([
                'read_at' => $readAt,
                'value' => $value,
                'previous_value' => $isBaseline ? null : $previous->value,
                'consumption' => $isBaseline ? null : bcsub((string) $value, (string) $previous->value, 3),
                'unit' => $locked->unit,
                'source' => $locked->capture_method,
                'notes' => $notes,
                'evidence_path' => $evidencePath,
                'is_baseline' => $isBaseline,
            ]);
        });
    }
}
