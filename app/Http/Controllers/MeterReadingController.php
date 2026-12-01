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
        $meter = Meter::query()->visible()->where('code', $request->validated('meter'))->firstOrFail();

        $path = $request->file('evidence')?->store('meter-readings');

        try {
            $reading = $record->handle(
                $meter,
                CarbonImmutable::parse($request->validated('read_at'), 'UTC'),
                $request->validated('value'),
                $request->validated('notes'),
                $path,
                (bool) $request->validated('baseline'),
            );
        } catch (\Throwable $e) {
            // No dejar archivos huérfanos si la captura se rechaza.
            if ($path) {
                Storage::delete($path);
            }

            throw $e;
        }

        $message = match (true) {
            $request->boolean('baseline') => "Nueva línea base de {$meter->code} guardada. No se calculó consumo.",
            $reading->is_baseline => "Primera lectura de {$meter->code} guardada como línea base.",
            default => "Lectura de {$meter->code} guardada. Consumo calculado: "
                .MeterReading::format($reading->consumption).' '.$meter->unitLabel().'.',
        };

        return redirect()->route('readings.show', $reading)->with('status', $message);
    }

    public function evidence(MeterReading $reading): StreamedResponse
    {
        // El alcance por organización ya se aplicó al resolver {reading}.
        abort_unless($reading->evidence_path && Storage::exists($reading->evidence_path), 404);

        return Storage::response($reading->evidence_path);
    }
}
