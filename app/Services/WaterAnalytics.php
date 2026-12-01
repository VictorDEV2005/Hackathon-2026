<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WaterAnalytics
{
    public function __construct(private WaterWorkspace $workspace) {}

    public function summary(array $context): array
    {
        $start = $context['start'];
        $end = $start->addMonth();
        $comparisonStart = $context['comparisonStart'];
        $comparisonEnd = $comparisonStart->addMonth();
        $comparisonReadings = $this->readings($context, $comparisonStart, $comparisonEnd);
        $previous = $comparisonReadings->sum('consumption_m3');
        $readings = $this->readings($context, $start, $end);
        $rates = $this->workspace->scoped($context, 'water_rates')->get()->groupBy('facility_id');
        $organizationRates = DB::table('water_rates')->where('organization_id', $context['organization']->id)->whereNull('facility_id')->get();
        $targets = $this->workspace->scoped($context, 'consumption_targets')->where('month_start', $start->toDateString())->get()->keyBy('facility_id');
        $facilities = $context['facility'] ? $context['facilities']->only([$context['facility']]) : $context['facilities'];
        $missingCost = $readings->isEmpty();
        $cost = 0.0;
        foreach ($readings as $reading) {
            $day = CarbonImmutable::parse($reading->read_at)->setTimezone($start->timezone)->toDateString();
            $active = fn ($rate) => $rate->effective_from <= $day && (! $rate->effective_to || $day < $rate->effective_to);
            $rate = $rates->get($reading->facility_id)?->first($active) ?? $organizationRates->first($active);
            if (! $rate || $rate->currency !== 'MXN') {
                $missingCost = true;
            } else {
                $cost += $reading->consumption_m3 * $rate->amount_per_m3;
            }
        }
        $consumption = $readings->sum('consumption_m3');
        $target = $facilities->isNotEmpty() && $facilities->count() === $targets->count() ? $targets->sum('target_m3') : null;
        if ($target === null && ! $context['facility'] && $context['membership']->facility_scope === 'all') {
            $target = DB::table('consumption_targets')->where('organization_id', $context['organization']->id)
                ->whereNull('facility_id')->where('month_start', $start->toDateString())->value('target_m3');
        }
        $today = CarbonImmutable::now($start->timezone);
        $days = $today < $start ? 0 : ($today >= $end ? $start->daysInMonth : $today->day);

        $daily = $readings->groupBy(fn ($reading) => CarbonImmutable::parse($reading->read_at)->setTimezone($start->timezone)->toDateString())
            ->map(fn ($items) => $items->sum('consumption_m3'))->sortKeys();
        $meters = $this->workspace->scoped($context, 'meters')->get()->keyBy('id');
        $areas = $this->workspace->scoped($context, 'facility_areas')->pluck('name', 'id');

        return [
            'company' => $context['organization']->name, 'period' => $start->format('Y-m'),
            'facility_ids' => $facilities->keys()->all(),
            'installation' => $context['facility'] ? $facilities->first()->name : 'Instalaciones autorizadas',
            'consumption' => $consumption, 'average' => $days ? $consumption / $days : null,
            'cost' => $missingCost ? null : round($cost, 2),
            'variation' => $previous > 0 && $today >= $end && $today >= $comparisonEnd && $readings->isNotEmpty()
                ? 100 * ($consumption - $previous) / $previous : null,
            'target' => $target, 'progress' => $target ? 100 * $consumption / $target : null,
            'projection' => $days && $today < $end ? $consumption / $days * $start->daysInMonth : null,
            'facilities' => $facilities->map(fn ($facility) => [
                'id' => $facility->id, 'name' => $facility->name, 'consumption' => $readings->where('facility_id', $facility->id)->sum('consumption_m3'),
            ])->values()->all(),
            'daily' => $daily->all(),
            'weekly' => $daily->groupBy(fn ($value, $day) => CarbonImmutable::parse($day)->startOfWeek()->toDateString())->map->sum()->all(),
            'monthly' => [$comparisonStart->format('Y-m') => $previous, $start->format('Y-m') => $consumption],
            'comparison' => [
                'period' => $comparisonStart->format('Y-m'),
                'total' => $comparisonReadings->isEmpty() ? null : $previous,
                'daily' => $this->alignedSeries($readings, $comparisonReadings, $start, 1),
                'weekly' => $this->alignedSeries($readings, $comparisonReadings, $start, 7),
            ],
            'areas' => $readings->groupBy(function ($reading) use ($facilities, $meters, $areas) {
                return $facilities[$reading->facility_id]->name.' · '.($areas[$meters[$reading->meter_id]->area_id] ?? 'Sin área');
            })->map(fn ($items) => $items->sum('consumption_m3'))->all(),
            'environment' => $this->environment($context),
        ];
    }

    private function environment(array $context): array
    {
        $start = $context['start'];
        $end = $start->addMonth();
        $samples = $this->workspace->scoped($context, 'discharge_samples')->where('sampled_at', '>=', $start->toIso8601String())
            ->where('sampled_at', '<', $end->toIso8601String());
        $statuses = $this->workspace->scoped($context, 'sample_results')->whereIn('sample_id', (clone $samples)->select('id'))
            ->selectRaw('evaluation_status, count(*) as total')->groupBy('evaluation_status')->pluck('total', 'evaluation_status');
        $comparable = collect(['within_limit', 'near_limit', 'outside_limit'])->sum(fn ($status) => $statuses->get($status, 0));

        return [
            'volume' => (clone $samples)->whereNotNull('reported_volume_m3')->exists() ? $samples->sum('reported_volume_m3') : null,
            'within' => $comparable ? 100 * ($statuses->get('within_limit', 0) + $statuses->get('near_limit', 0)) / $comparable : null,
            'alerts' => $this->workspace->scoped($context, 'alerts')->where('status', 'open')->count(),
            'incidents' => $this->workspace->scoped($context, 'incidents')->whereNotIn('status', ['resolved', 'closed'])->count(),
            'sampling' => $this->workspace->scoped($context, 'discharge_samples')->where('scheduled_at', '>=', now()->utc()->toIso8601String())
                ->whereNull('sampled_at')->whereNull('evidence_path')->orderBy('scheduled_at')->limit(5)
                ->get(['facility_id', 'scheduled_at'])->map(fn ($sample) => [
                    $context['facilities'][$sample->facility_id]->name,
                    CarbonImmutable::parse($sample->scheduled_at)->utc()->toDateString(),
                ])->all(),
        ];
    }

    private function readings(array $context, CarbonImmutable $start, CarbonImmutable $end): Collection
    {
        return $this->workspace->scoped($context, 'meter_readings')
            ->where('read_at', '>=', $start->toIso8601String())->where('read_at', '<', $end->toIso8601String())
            ->whereNotNull('consumption_m3')->get();
    }

    private function alignedSeries(Collection $current, Collection $comparison, CarbonImmutable $start, int $size): array
    {
        $bucket = static fn ($reading) => intdiv(CarbonImmutable::parse($reading->read_at)->setTimezone($start->timezone)->day - 1, $size) + 1;
        $currentTotals = $current->groupBy($bucket)->map->sum('consumption_m3');
        $comparisonTotals = $comparison->groupBy($bucket)->map->sum('consumption_m3');

        return $currentTotals->keys()->merge($comparisonTotals->keys())->unique()->sort()->map(fn ($index) => [
            'label' => $size === 1 ? 'Día '.$index : 'Semana '.$index,
            'current' => $currentTotals->get($index),
            'comparison' => $comparisonTotals->get($index),
        ])->values()->all();
    }
}
