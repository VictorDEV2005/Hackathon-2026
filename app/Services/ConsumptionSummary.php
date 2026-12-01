<?php

namespace App\Services;

use App\Models\MeterReading;
use App\Support\CurrentOrganization;
use App\Support\Format;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Indicadores de consumo de un mes, calculados a partir de las lecturas guardadas
 * de la organización actual. El consumo de una lectura es su diferencia contra la anterior;
 * las líneas base no suman. Los meses y los días se cuentan en la zona de presentación.
 *
 * Usa una sola consulta con joins por cálculo: la base suele estar en la nube y cada consulta cuesta.
 */
class ConsumptionSummary
{
    /** Mes de la lectura más reciente; sin lecturas, el mes actual. Evita un dashboard vacío al cambiar de mes en la demo. */
    public function referenceMonth(): CarbonInterface
    {
        $latest = MeterReading::query()->visible()->max('read_at');

        return $latest ? Carbon::parse($latest, 'UTC') : now();
    }

    public function forMonth(CarbonInterface $month, ?int $meterId = null): array
    {
        $start = Format::local($month)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $rows = $this->rows($start, $end, $meterId);
        $total = (float) $rows->sum('consumption');

        $daysInMonth = $start->daysInMonth;
        $nowLocal = Format::local(now());
        $elapsed = $nowLocal->between($start, $end) ? $nowLocal->day : $daysInMonth;

        $byDay = $rows->groupBy('day');
        $daily = [];
        foreach (range(1, $elapsed) as $day) {
            $daily[$day] = (float) ($byDay[$day] ?? collect())->sum('consumption');
        }

        $rate = (float) config('hydromap.rate_per_m3');
        $target = (float) config('hydromap.monthly_target_m3');
        $averageDaily = $elapsed > 0 ? $total / $elapsed : 0.0;

        $previousStart = $start->copy()->subMonthNoOverflow()->startOfMonth();
        $previousTotal = (float) $this->query($previousStart, $start->copy()->subSecond(), $meterId)->sum('r.consumption');

        $byFacility = $rows->groupBy('facility_id')->sortKeys()
            ->map(fn (Collection $group) => [
                'name' => $group->first()->facility,
                'total' => (float) $group->sum('consumption'),
            ])->values();

        $maxFacility = (float) $byFacility->max('total');
        $byFacility = $byFacility->map(fn ($row) => $row + [
            'bar' => $maxFacility > 0 ? round($row['total'] / $maxFacility * 100) : 0,
        ])->all();

        $byArea = $rows->groupBy(fn ($row) => $row->area ?? 'Sin área')
            ->map(fn (Collection $group, string $name) => [
                'name' => $name,
                'share' => $total > 0 ? round((float) $group->sum('consumption') / $total * 100) : 0,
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

    /** Lecturas con consumo del periodo, con su día local, instalación y área. */
    private function rows(CarbonInterface $from, CarbonInterface $to, ?int $meterId): Collection
    {
        return $this->query($from, $to, $meterId)
            ->get(['r.consumption', 'r.read_at', 'f.id as facility_id', 'f.name as facility', 'a.name as area'])
            ->map(function ($row) {
                $row->day = Format::local(Carbon::parse($row->read_at, 'UTC'))->day;

                return $row;
            });
    }

    private function query(CarbonInterface $from, CarbonInterface $to, ?int $meterId): Builder
    {
        $organizationId = CurrentOrganization::id();

        return DB::table('meter_readings as r')
            ->join('meters as m', 'm.id', '=', 'r.meter_id')
            ->join('facilities as f', 'f.id', '=', 'm.facility_id')
            ->leftJoin('facility_areas as a', 'a.id', '=', 'm.facility_area_id')
            // Alcance por organización; sin organización no hay datos.
            ->when($organizationId === null, fn ($query) => $query->whereRaw('1 = 0'), fn ($query) => $query->where('f.organization_id', $organizationId))
            ->whereNotNull('r.consumption')
            ->whereBetween('r.read_at', [$from->copy()->utc(), $to->copy()->utc()])
            ->when($meterId, fn ($query) => $query->where('r.meter_id', $meterId));
    }
}
