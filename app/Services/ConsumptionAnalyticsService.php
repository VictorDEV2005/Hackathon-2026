<?php

namespace App\Services;

use App\Models\ConsumptionTarget;
use App\Models\Facility;
use App\Models\MeterReading;
use App\Models\Organization;
use App\Models\WaterRate;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class ConsumptionAnalyticsService
{
    public function buildDashboardData(
        Organization $organization,
        ?Facility $selectedFacility,
        string $periodMonth,
        ?string $comparePeriodMonth,
        string $granularity
    ): array {
        $periodStart = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();

        $effectiveCompareMonth = $comparePeriodMonth ?: $periodStart->copy()->subMonth()->format('Y-m');
        $compareStart = Carbon::createFromFormat('Y-m', $effectiveCompareMonth)->startOfMonth();
        $compareEnd = $compareStart->copy()->endOfMonth();

        $facilityIds = $selectedFacility
            ? collect([$selectedFacility->id])
            : $organization->facilities()->pluck('id');

        $currentReadings = $this->fetchReadings($facilityIds, $periodStart, $periodEnd);
        $previousReadings = $this->fetchReadings($facilityIds, $compareStart, $compareEnd);

        $totalConsumption = round((float) $currentReadings->sum('consumption_value'), 2);
        $previousConsumption = round((float) $previousReadings->sum('consumption_value'), 2);

        $elapsedDays = $this->resolveElapsedDays($periodStart, $periodEnd);
        $daysInMonth = $periodStart->daysInMonth;
        $dailyAverage = $elapsedDays > 0 ? round($totalConsumption / $elapsedDays, 2) : 0.0;
        $projectedConsumption = round($dailyAverage * $daysInMonth, 2);

        $activeRate = $this->resolveApplicableRate($organization, $selectedFacility, $periodStart);
        $totalCost = $activeRate ? round($totalConsumption * (float) $activeRate->rate_per_m3, 2) : null;
        $projectedCost = $activeRate ? round($projectedConsumption * (float) $activeRate->rate_per_m3, 2) : null;

        $variationPercentage = $previousReadings->isNotEmpty() && $previousConsumption > 0
            ? round((($totalConsumption - $previousConsumption) / $previousConsumption) * 100, 1)
            : null;

        $target = $this->resolveTarget($organization, $selectedFacility, $periodMonth);
        $targetVolume = $target ? (float) $target->target_volume_m3 : null;
        $targetProgress = ($targetVolume !== null && $targetVolume > 0)
            ? round(($totalConsumption / $targetVolume) * 100, 1)
            : null;

        return [
            'period_month' => $periodMonth,
            'period_label' => ucfirst($periodStart->locale('es')->isoFormat('MMMM YYYY')),
            'compare_period_month' => $effectiveCompareMonth,
            'compare_period_label' => ucfirst($compareStart->locale('es')->isoFormat('MMMM YYYY')),
            'granularity' => $granularity,
            'kpis' => [
                'total_consumption_m3' => $totalConsumption,
                'daily_average_m3' => $dailyAverage,
                'total_cost_mxn' => $totalCost,
                'rate_per_m3' => $activeRate ? (float) $activeRate->rate_per_m3 : null,
                'variation_percentage' => $variationPercentage,
                'previous_consumption_m3' => $previousReadings->isNotEmpty() ? $previousConsumption : null,
                'target_volume_m3' => $targetVolume,
                'target_progress_percentage' => $targetProgress,
                'projected_consumption_m3' => $projectedConsumption,
                'projected_cost_mxn' => $projectedCost,
            ],
            'trends' => [
                'daily' => $this->buildDailySeries($currentReadings, $previousReadings, $periodStart, $compareStart),
                'weekly' => $this->buildWeeklySeries($currentReadings, $previousReadings, $periodStart, $compareStart),
                'monthly' => $this->buildMonthlySeries($facilityIds, $periodStart),
            ],
            'distribution' => $selectedFacility
                ? $this->buildAreaDistribution($selectedFacility, $currentReadings, $totalConsumption)
                : $this->buildFacilityDistribution($organization, $currentReadings, $totalConsumption),
            'distribution_mode' => $selectedFacility ? 'area' : 'facility',
        ];
    }

    private function fetchReadings(Collection $facilityIds, Carbon $start, Carbon $end): Collection
    {
        if ($facilityIds->isEmpty()) {
            return collect();
        }

        return MeterReading::query()
            ->with(['meter.facility', 'meter.area'])
            ->whereHas('meter', fn ($query) => $query->whereIn('facility_id', $facilityIds))
            ->whereBetween('recorded_at', [$start->copy()->utc(), $end->copy()->utc()])
            ->orderBy('recorded_at')
            ->get();
    }

    private function resolveElapsedDays(Carbon $periodStart, Carbon $periodEnd): int
    {
        $now = Carbon::now();

        if ($now->lt($periodStart)) {
            return 0;
        }

        if ($now->gt($periodEnd)) {
            return $periodStart->daysInMonth;
        }

        return max(1, (int) $periodStart->diffInDays($now) + 1);
    }

    private function resolveApplicableRate(Organization $organization, ?Facility $facility, Carbon $periodStart): ?WaterRate
    {
        $date = $periodStart->toDateString();

        if ($facility) {
            $facilityRate = WaterRate::query()
                ->where('organization_id', $organization->id)
                ->where('facility_id', $facility->id)
                ->where('valid_from', '<=', $date)
                ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>=', $date))
                ->orderByDesc('valid_from')
                ->first();

            if ($facilityRate) {
                return $facilityRate;
            }
        }

        return WaterRate::query()
            ->where('organization_id', $organization->id)
            ->whereNull('facility_id')
            ->where('valid_from', '<=', $date)
            ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>=', $date))
            ->orderByDesc('valid_from')
            ->first();
    }

    private function resolveTarget(Organization $organization, ?Facility $facility, string $periodMonth): ?ConsumptionTarget
    {
        if ($facility) {
            $facilityTarget = ConsumptionTarget::query()
                ->where('organization_id', $organization->id)
                ->where('facility_id', $facility->id)
                ->where('period_month', $periodMonth)
                ->first();

            if ($facilityTarget) {
                return $facilityTarget;
            }
        }

        return ConsumptionTarget::query()
            ->where('organization_id', $organization->id)
            ->whereNull('facility_id')
            ->where('period_month', $periodMonth)
            ->first();
    }

    private function buildDailySeries(
        Collection $currentReadings,
        Collection $previousReadings,
        Carbon $periodStart,
        Carbon $compareStart
    ): array {
        $currentGrouped = $currentReadings->groupBy(fn ($r) => (int) $r->recorded_at->format('j'));
        $previousGrouped = $previousReadings->groupBy(fn ($r) => (int) $r->recorded_at->format('j'));

        $days = max($periodStart->daysInMonth, $compareStart->daysInMonth);
        $series = [];

        for ($day = 1; $day <= $days; $day++) {
            $series[] = [
                'label' => 'Día ' . $day,
                'current' => round((float) ($currentGrouped->get($day)?->sum('consumption_value') ?? 0), 2),
                'previous' => round((float) ($previousGrouped->get($day)?->sum('consumption_value') ?? 0), 2),
            ];
        }

        return $series;
    }

    private function buildWeeklySeries(
        Collection $currentReadings,
        Collection $previousReadings,
        Carbon $periodStart,
        Carbon $compareStart
    ): array {
        $series = [];

        for ($week = 1; $week <= 5; $week++) {
            $startDay = (($week - 1) * 7) + 1;
            $endDay = min($week * 7, 31);

            $currentSum = $currentReadings
                ->filter(fn ($r) => (int) $r->recorded_at->format('j') >= $startDay && (int) $r->recorded_at->format('j') <= $endDay)
                ->sum('consumption_value');

            $previousSum = $previousReadings
                ->filter(fn ($r) => (int) $r->recorded_at->format('j') >= $startDay && (int) $r->recorded_at->format('j') <= $endDay)
                ->sum('consumption_value');

            if ($startDay <= $periodStart->daysInMonth || $startDay <= $compareStart->daysInMonth) {
                $series[] = [
                    'label' => 'Semana ' . $week,
                    'current' => round((float) $currentSum, 2),
                    'previous' => round((float) $previousSum, 2),
                ];
            }
        }

        return $series;
    }

    private function buildMonthlySeries(Collection $facilityIds, Carbon $periodStart): array
    {
        $series = [];

        for ($offset = 5; $offset >= 0; $offset--) {
            $targetMonth = $periodStart->copy()->subMonths($offset);
            $readings = $this->fetchReadings(
                $facilityIds,
                $targetMonth->copy()->startOfMonth(),
                $targetMonth->copy()->endOfMonth()
            );

            $series[] = [
                'label' => ucfirst($targetMonth->locale('es')->isoFormat('MMM YYYY')),
                'current' => round((float) $readings->sum('consumption_value'), 2),
                'previous' => 0.0,
            ];
        }

        return $series;
    }

    private function buildFacilityDistribution(
        Organization $organization,
        Collection $readings,
        float $totalConsumption
    ): array {
        $facilities = $organization->facilities()->orderBy('name')->get();
        $grouped = $readings->groupBy(fn ($r) => $r->meter->facility_id);

        return $facilities->map(function (Facility $facility) use ($grouped, $totalConsumption) {
            $volume = round((float) ($grouped->get($facility->id)?->sum('consumption_value') ?? 0), 2);
            $share = $totalConsumption > 0 ? round(($volume / $totalConsumption) * 100, 1) : 0.0;

            return [
                'id' => $facility->id,
                'name' => $facility->name,
                'subtitle' => $facility->type . ' · ' . $facility->location,
                'volume_m3' => $volume,
                'share_percentage' => $share,
            ];
        })->values()->all();
    }

    private function buildAreaDistribution(
        Facility $facility,
        Collection $readings,
        float $totalConsumption
    ): array {
        $areas = $facility->areas()->orderBy('name')->get();
        $grouped = $readings->groupBy(fn ($r) => $r->meter->facility_area_id ?? 0);

        $rows = $areas->map(function ($area) use ($grouped, $totalConsumption) {
            $volume = round((float) ($grouped->get($area->id)?->sum('consumption_value') ?? 0), 2);
            $share = $totalConsumption > 0 ? round(($volume / $totalConsumption) * 100, 1) : 0.0;

            return [
                'id' => $area->id,
                'name' => $area->name,
                'subtitle' => 'Área operativa',
                'volume_m3' => $volume,
                'share_percentage' => $share,
            ];
        })->values()->all();

        $unassignedVolume = round((float) ($grouped->get(0)?->sum('consumption_value') ?? 0), 2);
        if ($unassignedVolume > 0) {
            $rows[] = [
                'id' => 0,
                'name' => 'Sin área asignada',
                'subtitle' => 'Medidores generales',
                'volume_m3' => $unassignedVolume,
                'share_percentage' => $totalConsumption > 0 ? round(($unassignedVolume / $totalConsumption) * 100, 1) : 0.0,
            ];
        }

        return $rows;
    }
}