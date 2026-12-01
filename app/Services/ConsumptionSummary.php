<?php

namespace App\Services;

use App\Models\MeterReading;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Indicadores de consumo de un mes, calculados a partir de las lecturas guardadas.
 * El consumo de una lectura es su diferencia contra la anterior; las líneas base no suman.
 */
class ConsumptionSummary
{
    /** Mes de la lectura más reciente; sin lecturas, el mes actual. Evita un dashboard vacío al cambiar de mes en la demo. */
    public function referenceMonth(): CarbonInterface
    {
        $latest = MeterReading::query()->max('read_at');

        return $latest ? Carbon::parse($latest) : now();
    }

    public function forMonth(CarbonInterface $month, ?int $meterId = null): array
    {
        $start = $month->copy()->startOfMonth();
        $end = $month->copy()->endOfMonth();

        $readings = $this->readings($start, $end, $meterId);
        $total = (float) $readings->sum('consumption');

        $daysInMonth = $start->daysInMonth;
        $elapsed = now()->between($start, $end) ? now()->day : $daysInMonth;

        $daily = [];
        foreach (range(1, $elapsed) as $day) {
            $daily[$day] = (float) $readings->filter(fn ($r) => $r->read_at->day === $day)->sum('consumption');
        }

        $rate = (float) config('hydromap.rate_per_m3');
        $target = (float) config('hydromap.monthly_target_m3');
        $averageDaily = $elapsed > 0 ? $total / $elapsed : 0.0;

        $previousTotal = (float) MeterReading::query()
            ->whereNotNull('consumption')
            ->whereBetween('read_at', [$start->copy()->subMonthNoOverflow()->startOfMonth(), $start->copy()->subSecond()])
            ->when($meterId, fn ($query) => $query->where('meter_id', $meterId))
            ->sum('consumption');

        $byFacility = $readings->groupBy(fn ($r) => $r->meter->facility_id)->sortKeys()
            ->map(fn (Collection $rows) => [
                'name' => $rows->first()->meter->facility->name,
                'total' => (float) $rows->sum('consumption'),
            ])->values();

        $maxFacility = (float) $byFacility->max('total');
        $byFacility = $byFacility->map(fn ($row) => $row + [
            'bar' => $maxFacility > 0 ? round($row['total'] / $maxFacility * 100) : 0,
        ])->all();

        $byArea = $readings->groupBy(fn ($r) => $r->meter->area?->name ?? 'Sin área')
            ->map(fn (Collection $rows, string $name) => [
                'name' => $name,
                'share' => $total > 0 ? round((float) $rows->sum('consumption') / $total * 100) : 0,
            ])->sortByDesc('share')->values()->all();

        $cumulative = [];
        $running = 0.0;
        foreach ($daily as $day => $value) {
            $running += $value;
            $cumulative[$day] = $running * $rate;
        }

        return [
            'month' => $start,
            'total' => $total,
            'average_daily' => $averageDaily,
            'cost' => $total * $rate,
            'rate' => $rate,
            'target' => $target,
            'target_pct' => $target > 0 ? $total / $target * 100 : null,
            // Sin periodo anterior comparable la variación no está disponible (RF-07).
            'variation_pct' => $previousTotal > 0 ? ($total - $previousTotal) / $previousTotal * 100 : null,
            'projection' => $averageDaily * $daysInMonth,
            'daily' => $daily,
            'cost_curve' => $cumulative,
            'by_facility' => $byFacility,
            'by_area' => $byArea,
            'days_in_month' => $daysInMonth,
        ];
    }

    /** @return Collection<int, MeterReading> */
    private function readings(CarbonInterface $from, CarbonInterface $to, ?int $meterId): Collection
    {
        return MeterReading::query()
            ->with('meter.facility', 'meter.area')
            ->whereNotNull('consumption')
            ->whereBetween('read_at', [$from, $to])
            ->when($meterId, fn ($query) => $query->where('meter_id', $meterId))
            ->get();
    }
}
