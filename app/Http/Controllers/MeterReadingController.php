<?php

namespace App\Http\Controllers;

use App\Actions\RecordMeterReading;
use App\Http\Requests\StoreMeterReadingRequest;
use App\Models\Meter;
use App\Models\MeterReading;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MeterReadingController extends Controller
{
    public function store(StoreMeterReadingRequest $request, RecordMeterReading $record): RedirectResponse
    {
        $meter = Meter::where('code', $request->validated('meter'))->firstOrFail();

        $path = $request->file('evidence')?->store('meter-readings');

        try {
            $reading = $record->handle(
                $meter,
                CarbonImmutable::parse($request->validated('read_at')),
                $request->validated('value'),
                $request->validated('notes'),
                $path,
            );
        } catch (\Throwable $e) {
            // No dejar archivos huérfanos si la captura se rechaza.
            if ($path) {
                Storage::delete($path);
            }

            throw $e;
        }

        $message = $reading->is_baseline
            ? "Primera lectura de {$meter->code} guardada como línea base."
            : "Lectura de {$meter->code} guardada. Consumo calculado: "
                .MeterReading::format($reading->consumption).' '.$meter->unitLabel().'.';

        return redirect()->route('readings.show', $reading)->with('status', $message);
    }

    public function evidence(MeterReading $reading): StreamedResponse
    {
        // Pendiente: autorizar por organización/instalación cuando exista autenticación.
        abort_unless($reading->evidence_path && Storage::exists($reading->evidence_path), 404);

        return Storage::response($reading->evidence_path);
    }
}
