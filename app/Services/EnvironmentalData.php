<?php

namespace App\Services;

use App\Models\DischargePoint;
use App\Models\DischargeSample;
use App\Models\EvaluationCriterion;
use App\Models\Laboratory;
use App\Models\SampleResult;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PDOException;

class EnvironmentalData
{
    private const MONTHS = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $base = config('environmental');

        try {
            $data = DischargePoint::query()->exists()
                ? array_merge($base, $this->fromDatabase($base), ['source' => 'database'])
                : array_merge($base, ['source' => 'demo']);
        } catch (QueryException|PDOException) {
            $data = array_merge($base, ['source' => 'demo']);
        }

        return $this->cache = $data;
    }

    private function fromDatabase(array $base): array
    {
        $today = now()->startOfDay();
        $facilities = DB::table('facilities')->orderBy('name')->pluck('name', 'id');
        $points = DischargePoint::query()->orderBy('code')->get();
        $samples = DischargeSample::query()->with('laboratory')->get();
        $results = SampleResult::query()->with(['sample.laboratory', 'criterion'])->get();
        $criteria = EvaluationCriterion::query()->orderBy('discharge_point_id')->orderBy('parameter_code')->orderBy('effective_from')->get();
        $laboratories = Laboratory::query()->orderBy('name')->get();

        $parameters = $base['parameters'];
        foreach ($points->pluck('parameters')->flatten()->merge($results->pluck('parameter_code'))->unique() as $code) {
            $parameters[$code] ??= ['label' => $code, 'unit' => ''];
        }

        $pointRows = $points->mapWithKeys(fn (DischargePoint $point) => [
            $point->id => $this->point($point, $facilities, $samples, $results, $today),
        ])->all();

        $upcoming = $samples
            ->filter(fn ($s) => $s->sampled_at === null && $s->scheduled_at?->gte($today))
            ->sortBy('scheduled_at');
        $next = $upcoming->first();
        $trend = $this->trend($results, $pointRows);

        return [
            'parameters' => $parameters,
            'facility_options' => $facilities->all(),
            'points' => $pointRows,
            'summary' => [
                'volume' => $this->number($points->sum('reported_volume_m3'), 0) . ' m³',
                'period' => 'Volumen reportado',
                'next_sample' => $next ? $this->date($next->scheduled_at) : 'Sin programar',
                'next_sample_detail' => $next ? ($pointRows[$next->discharge_point_id]['name'] ?? '') . ' · ' . ($facilities[$next->facility_id] ?? '') : 'Solicita un muestreo en Laboratorios',
                'trend_title' => $trend['trend_title'],
                'trend_detail' => $trend['trend_detail'],
            ],
            'cod_trend' => $trend['trend'],
            'criteria' => $criteria->map(fn (EvaluationCriterion $c) => [
                'id' => $c->id,
                'point' => $c->discharge_point_id,
                'parameter' => $c->parameter_code,
                'type' => $c->type(),
                'min' => $c->lower_limit,
                'max' => $c->upper_limit,
                'unit' => $c->unit,
                'reference' => $c->reference,
                'version' => $c->version,
                'proximity_band' => $c->proximity_band,
                'valid_from' => $this->date($c->effective_from),
                'active' => $c->effective_from->lte($today) && ($c->effective_to === null || $c->effective_to->gte($today)),
                'description' => $c->describe(),
            ])->values()->all(),
            'matrix' => $results
                ->sortByDesc(fn ($r) => $r->sample?->sampled_at ?? $r->sample?->scheduled_at)
                ->map(fn (SampleResult $r) => $this->matrixRow($r, $criteria, $today))
                ->values()->all(),
            'obligations' => $this->obligations($upcoming, $laboratories, $pointRows, $facilities, $today),
            'laboratories' => $laboratories->map(fn (Laboratory $lab) => $this->laboratory($lab, $today))->all(),
            'studies' => $this->studies($samples, $results, $pointRows, $facilities),
            'history_by_installation' => $this->history($samples, $facilities),
        ];
    }

    private function point(DischargePoint $point, Collection $facilities, Collection $samples, Collection $results, Carbon $today): array
    {
        $pointSamples = $samples->where('discharge_point_id', $point->id);
        $pointResults = $results->where('discharge_point_id', $point->id);
        $last = $pointSamples->whereNotNull('sampled_at')->sortByDesc('sampled_at')->first();
        $scheduled = $pointSamples->filter(fn ($s) => $s->sampled_at === null && $s->scheduled_at !== null)->sortBy('scheduled_at');
        $statuses = $pointResults->pluck('evaluation_status');
        $awaitingResults = $pointSamples->contains(fn ($s) => $s->sampled_at !== null && $results->where('sample_id', $s->id)->isEmpty());

        $state = match (true) {
            $statuses->contains('outside_limit') => 'outside_limit',
            $statuses->contains('near_limit') => 'near_limit',
            $statuses->contains('pending') || $awaitingResults => 'pending',
            $statuses->contains('within_limit') => 'within_limit',
            $statuses->isNotEmpty() => 'not_applicable',
            default => 'pending',
        };

        return [
            'id' => $point->id,
            'code' => $point->code,
            'name' => $point->name,
            'facility_id' => $point->facility_id,
            'installation' => $facilities[$point->facility_id] ?? 'Instalación ' . $point->facility_id,
            'destination' => $point->destination ?? 'Sin destino registrado',
            'volume' => $point->reported_volume_m3 !== null ? $this->number($point->reported_volume_m3, 0) . ' m³' : '—',
            'last_sample' => $last ? $this->date($last->sampled_at) : 'Sin muestreo',
            'next_sample' => $scheduled->first(fn ($s) => $s->scheduled_at->gte($today)) ? $this->date($scheduled->first(fn ($s) => $s->scheduled_at->gte($today))->scheduled_at) : 'Sin programar',
            'out_of_criteria' => $statuses->filter(fn ($s) => $s === 'outside_limit')->count(),
            'state' => $state,
            'parameters' => array_values($point->parameters ?? []),
            'measurements' => $pointResults
                ->sortByDesc(fn ($r) => $r->sample?->sampled_at)
                ->map(fn (SampleResult $r) => [
                    'date' => $this->date($r->sample?->sampled_at),
                    'parameter' => $r->parameter_code,
                    'value' => EvaluationCriterion::number($r->measured_value),
                    'unit' => $r->unit,
                    'source' => $r->sample?->laboratory?->name ?? $r->sample?->source_name ?? 'Sin responsable',
                    'evidence' => $r->sample?->evidence_path ? basename($r->sample->evidence_path) : 'Sin evidencia',
                ])->values()->all(),
            'scheduled' => $scheduled->map(fn (DischargeSample $s) => [
                'date' => $this->date($s->scheduled_at),
                'laboratory' => $s->laboratory?->name ?? 'Laboratorio por asignar',
                'scope' => $s->analysis_requested ?? 'Parámetros por definir',
                'folio' => $this->folio($s->id),
            ])->values()->all(),
        ];
    }

    private function matrixRow(SampleResult $result, Collection $criteria, Carbon $today): array
    {
        $criterion = $result->criterion;
        $note = null;

        if ($criterion === null) {
            $candidate = $criteria->first(fn ($c) => $c->discharge_point_id === $result->discharge_point_id
                && $c->parameter_code === $result->parameter_code
                && ($c->effective_to === null || $c->effective_to->gte($today)));

            $note = $candidate
                ? "Unidad incompatible con el criterio ({$result->unit} frente a {$candidate->unit}). Corrige la unidad para clasificar."
                : 'Falta un criterio aplicable para este parámetro.';
        } elseif ($criterion->not_applicable) {
            $note = 'Determinación explícita del responsable ambiental.';
        }

        return [
            'point' => $result->discharge_point_id,
            'parameter' => $result->parameter_code,
            'result' => EvaluationCriterion::number($result->measured_value),
            'unit' => $result->unit,
            'date' => $this->date($result->sample?->sampled_at ?? $result->sample?->scheduled_at),
            'criterion' => $criterion?->describe() ?? (isset($candidate) && $candidate ? $candidate->describe() : 'Sin criterio configurado'),
            'reference' => $criterion ? "{$criterion->reference} · {$criterion->version}" : '—',
            'state' => $result->evaluation_status,
            'evidence' => $result->sample?->evidence_path ? basename($result->sample->evidence_path) : 'Sin evidencia',
            'note' => $note,
        ];
    }

    private function trend(Collection $results, array $points): array
    {
        $series = $results
            ->filter(fn ($r) => $r->parameter_code === 'cod' && $r->criterion?->upper_limit && $r->sample?->sampled_at)
            ->groupBy('discharge_point_id')
            ->sortByDesc(fn ($group) => $group->count())
            ->first();

        if (! $series) {
            return ['trend' => [], 'trend_title' => 'Historial de DQO', 'trend_detail' => 'Aún no hay resultados de DQO evaluados.'];
        }

        $first = $series->first();

        return [
            'trend' => $series->sortBy(fn ($r) => $r->sample->sampled_at)->take(-8)->map(fn ($r) => [
                'label' => $r->sample->sampled_at->day . ' ' . self::MONTHS[$r->sample->sampled_at->month - 1],
                'percent' => (int) round($r->measured_value / $r->criterion->upper_limit * 100),
            ])->values()->all(),
            'trend_title' => 'Historial de DQO · ' . ($points[$first->discharge_point_id]['name'] ?? ''),
            'trend_detail' => 'Porcentaje del criterio (≤ ' . EvaluationCriterion::number($first->criterion->upper_limit) . ' ' . $first->criterion->unit . ').',
        ];
    }

    private function obligations(Collection $upcoming, Collection $laboratories, array $points, Collection $facilities, Carbon $today): array
    {
        $samples = $upcoming->map(fn ($s) => [
            'sort' => $s->scheduled_at,
            'date' => $this->date($s->scheduled_at),
            'title' => 'Muestreo · ' . ($points[$s->discharge_point_id]['name'] ?? ''),
            'detail' => ($facilities[$s->facility_id] ?? '') . ' · ' . ($s->laboratory?->name ?? 'Laboratorio por asignar'),
        ]);

        $accreditations = $laboratories
            ->filter(fn ($lab) => $lab->accreditation_until && $lab->accreditation_until->between($today, $today->copy()->addDays(60)))
            ->map(fn ($lab) => [
                'sort' => $lab->accreditation_until,
                'date' => $this->date($lab->accreditation_until),
                'title' => 'Vence acreditación',
                'detail' => $lab->name,
            ]);

        return $samples->concat($accreditations)->sortBy('sort')->take(6)->map(fn ($item) => collect($item)->except('sort')->all())->values()->all();
    }

    private function laboratory(Laboratory $lab, Carbon $today): array
    {
        $until = $lab->accreditation_until;

        [$state, $tone] = match (true) {
            $until === null => ['Sin vigencia', 'neutral'],
            $until->lt($today) => ['Vencida', 'danger'],
            $until->lte($today->copy()->addDays(60)) => ['Por vencer', 'notice'],
            default => ['Acreditado', 'positive'],
        };

        return [
            'id' => $lab->id,
            'name' => $lab->name,
            'reference' => $lab->accreditation_reference ?? 'Sin referencia registrada',
            'scope' => $lab->accreditation_scope ?? 'Por confirmar',
            'accreditation' => $until ? ($until->lt($today) ? 'Venció el ' : 'Vigente hasta ') . $this->date($until) : 'Sin fecha registrada',
            'state' => $state,
            'tone' => $tone,
            'documents' => $lab->certificate_path ? [basename($lab->certificate_path)] : [],
        ];
    }

    private function studies(Collection $samples, Collection $results, array $points, Collection $facilities): array
    {
        return $samples
            ->filter(fn ($s) => $s->laboratory_id !== null || $s->analysis_requested !== null)
            ->sortByDesc(fn ($s) => $s->sampled_at ?? $s->scheduled_at)
            ->map(function (DischargeSample $s) use ($results, $points, $facilities) {
                [$state, $tone] = match (true) {
                    $s->evidence_path !== null => ['Recibido', 'positive'],
                    $s->sampled_at !== null || $results->where('sample_id', $s->id)->isNotEmpty() => ['En análisis', 'notice'],
                    default => ['Programado', 'neutral'],
                };

                return [
                    'id' => $s->id,
                    'folio' => $this->folio($s->id),
                    'title' => $s->analysis_requested ?? 'Análisis por definir',
                    'laboratory' => $s->laboratory?->name ?? 'Laboratorio por asignar',
                    'installation' => $facilities[$s->facility_id] ?? '',
                    'point' => $points[$s->discharge_point_id]['name'] ?? '',
                    'date' => $this->date($s->sampled_at ?? $s->scheduled_at),
                    'state' => $state,
                    'tone' => $tone,
                    'report' => $s->evidence_path ? basename($s->evidence_path) : null,
                ];
            })->values()->all();
    }

    private function history(Collection $samples, Collection $facilities): array
    {
        return $facilities->map(function ($name, $id) use ($samples) {
            $facilitySamples = $samples->where('facility_id', $id)->filter(fn ($s) => $s->laboratory_id !== null || $s->analysis_requested !== null);
            $last = $facilitySamples->max(fn ($s) => $s->sampled_at ?? $s->scheduled_at);

            return [
                'installation' => $name,
                'studies' => $facilitySamples->count(),
                'received' => $facilitySamples->whereNotNull('evidence_path')->count(),
                'last' => $last ? $this->date($last) : 'Sin estudios registrados',
            ];
        })->values()->all();
    }

    private function date(?Carbon $date): string
    {
        return $date ? $date->day . ' ' . self::MONTHS[$date->month - 1] . ' ' . $date->year : '—';
    }

    private function number(float $value, int $decimals): string
    {
        return number_format($value, $decimals, '.', ',');
    }

    private function folio(int $id): string
    {
        return 'LAB-' . str_pad((string) $id, 3, '0', STR_PAD_LEFT);
    }
}
