<?php

namespace App\Http\Controllers;

use App\Http\Requests\Environmental\AttachReportRequest;
use App\Http\Requests\Environmental\StoreCriterionRequest;
use App\Http\Requests\Environmental\StoreDischargePointRequest;
use App\Http\Requests\Environmental\StoreMeasurementRequest;
use App\Http\Requests\Environmental\StoreSampleRequest;
use App\Models\DischargePoint;
use App\Models\DischargeSample;
use App\Models\EvaluationCriterion;
use App\Services\EnvironmentalEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class EnvironmentalController extends Controller
{
    public function storePoint(StoreDischargePointRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DischargePoint::create($data + [
            'organization_id' => DB::table('facilities')->where('id', $data['facility_id'])->value('organization_id'),
        ]);

        return back()->with('environmental_status', "Punto de descarga {$data['code']} registrado.");
    }

    public function storeMeasurement(StoreMeasurementRequest $request, EnvironmentalEvaluator $evaluator): RedirectResponse
    {
        $data = $request->validated();
        $point = DischargePoint::findOrFail($data['discharge_point_id']);
        $sampledAt = $request->date('sampled_at');

        $criterion = EvaluationCriterion::query()
            ->where('discharge_point_id', $point->id)
            ->where('parameter_code', $data['parameter_code'])
            ->activeOn($sampledAt)
            ->latest('effective_from')
            ->first();

        $unitMatches = $criterion !== null && $criterion->unit === $data['unit'];

        $status = $unitMatches
            ? $evaluator->evaluate((float) $data['measured_value'], $criterion->lower_limit, $criterion->upper_limit, $criterion->proximity_band, $criterion->not_applicable)
            : 'pending';

        DB::transaction(function () use ($request, $data, $point, $sampledAt, $criterion, $unitMatches, $status) {
            $sample = DischargeSample::create([
                'organization_id' => $point->organization_id,
                'facility_id' => $point->facility_id,
                'discharge_point_id' => $point->id,
                'laboratory_id' => $data['laboratory_id'] ?? null,
                'sampled_at' => $sampledAt,
                'evidence_path' => $request->file('evidence')?->store('evidencias/ambiental'),
                'notes' => $data['notes'] ?? null,
                'source_name' => $data['source_name'] ?? null,
            ]);

            $sample->results()->create([
                'organization_id' => $point->organization_id,
                'facility_id' => $point->facility_id,
                'discharge_point_id' => $point->id,
                'criterion_id' => $unitMatches ? $criterion->id : null,
                'parameter_code' => $data['parameter_code'],
                'unit' => $data['unit'],
                'measured_value' => $data['measured_value'],
                'analysis_method' => $data['analysis_method'] ?? null,
                'evaluation_status' => $status,
            ]);
        });

        $label = config("environmental.states.{$status}.label");
        $reason = match (true) {
            $criterion === null => ' (sin criterio aplicable)',
            ! $unitMatches => " (unidad incompatible: el criterio usa {$criterion->unit})",
            default => '',
        };

        return back()->with('environmental_status', "Medición registrada. Estado: {$label}{$reason}.");
    }

    public function storeCriterion(StoreCriterionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $point = DischargePoint::findOrFail($data['discharge_point_id']);
        $from = $request->date('effective_from');
        $notApplicable = $data['type'] === 'not_applicable';

        $previous = EvaluationCriterion::query()
            ->where('discharge_point_id', $point->id)
            ->where('parameter_code', $data['parameter_code'])
            ->where('unit', $data['unit']);

        $version = 'v' . ($previous->count() + 1);

        DB::transaction(function () use ($previous, $point, $data, $from, $notApplicable, $version, $request) {
            (clone $previous)
                ->whereNull('effective_to')
                ->whereDate('effective_from', '<', $from)
                ->update(['effective_to' => $from->copy()->subDay()]);

            EvaluationCriterion::create([
                'organization_id' => $point->organization_id,
                'facility_id' => $point->facility_id,
                'discharge_point_id' => $point->id,
                'parameter_code' => $data['parameter_code'],
                'unit' => $data['unit'],
                'reference' => $data['reference'],
                'version' => $version,
                'effective_from' => $from,
                'lower_limit' => $notApplicable || $data['type'] === 'max' ? null : $data['lower_limit'],
                'upper_limit' => $notApplicable || $data['type'] === 'min' ? null : $data['upper_limit'],
                'not_applicable' => $notApplicable,
                'is_illustrative' => $request->boolean('is_illustrative'),
                'proximity_band' => $data['proximity_percent'] / 100,
            ]);
        });

        return back()->with('environmental_status', "Criterio guardado como versión {$version}. Las evaluaciones anteriores conservan su versión.");
    }

    public function storeSample(StoreSampleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $point = DischargePoint::findOrFail($data['discharge_point_id']);
        $labels = collect($data['parameters'])->map(fn ($code) => config("environmental.parameters.{$code}.label"))->implode(', ');

        $sample = DischargeSample::create([
            'organization_id' => $point->organization_id,
            'facility_id' => $point->facility_id,
            'discharge_point_id' => $point->id,
            'laboratory_id' => $data['laboratory_id'],
            'scheduled_at' => $request->date('scheduled_at'),
            'analysis_requested' => mb_substr($labels, 0, 150),
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('environmental_status', 'Solicitud LAB-' . str_pad((string) $sample->id, 3, '0', STR_PAD_LEFT) . " registrada para {$point->name}.");
    }

    public function attachReport(AttachReportRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $sample = DischargeSample::findOrFail($data['sample_id']);

        $sample->update([
            'evidence_path' => $request->file('report')->store('informes/laboratorio'),
            'sampled_at' => $sample->sampled_at ?? $request->date('received_at'),
            'notes' => trim(($sample->notes ?? '') . "\n" . ($data['notes'] ?? '')) ?: null,
        ]);

        return back()->with('environmental_status', 'Informe adjuntado al estudio LAB-' . str_pad((string) $sample->id, 3, '0', STR_PAD_LEFT) . '.');
    }
}
