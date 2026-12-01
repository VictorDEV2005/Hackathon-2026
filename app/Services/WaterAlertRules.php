<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class WaterAlertRules
{
    public function run(): void
    {
        DB::table('organizations')->orderBy('id')->each(function ($organization): void {
            $today = CarbonImmutable::today($organization->timezone);
            $scope = ['organization_id' => $organization->id];
            $this->environmental($scope, $today);
            $this->consumption($scope, $today);
        });
    }

    private function environmental(array $scope, CarbonImmutable $today): void
    {
        DB::table('sample_results')->where($scope)->whereIn('evaluation_status', ['near_limit', 'outside_limit'])
            ->orderBy('id')->each(function ($result) use ($scope): void {
                $outside = $result->evaluation_status === 'outside_limit';
                $this->insert($scope, $result->facility_id, 'environmental_limit', 'result:'.$result->id, $outside ? 'high' : 'preventive',
                    $result->parameter_code.($outside ? ' fuera del límite' : ' próximo al límite'), ['discharge_point_id' => $result->discharge_point_id]);
            });
        DB::table('discharge_samples')->where($scope)->whereNotNull('scheduled_at')->whereNull('sampled_at')->whereNull('evidence_path')
            ->where('scheduled_at', '<', $today->addDays(8)->utc()->toIso8601String())->orderBy('id')
            ->each(function ($sample) use ($scope, $today): void {
                $overdue = substr($sample->scheduled_at, 0, 10) < $today->toDateString();
                $this->insert($scope, $sample->facility_id, 'sampling_due', 'sampling:'.$sample->id.($overdue ? ':overdue' : ':upcoming'),
                    'preventive', $overdue ? 'Muestreo pendiente' : 'Muestreo próximo', ['discharge_point_id' => $sample->discharge_point_id]);
            });
        DB::table('laboratories')->where($scope)->whereBetween('accreditation_until', [$today->toDateString(), $today->addDays(30)->toDateString()])
            ->orderBy('id')->each(function ($lab) use ($scope): void {
                $facilities = DB::table('discharge_samples')->where($scope)->where('laboratory_id', $lab->id)->distinct()->pluck('facility_id');
                foreach ($facilities as $facility) {
                    $this->insert($scope, $facility, 'accreditation_due', "lab:{$lab->id}:{$facility}:{$lab->accreditation_until}", 'preventive', 'Acreditación de laboratorio próxima a vencer');
                }
            });
    }

    private function consumption(array $scope, CarbonImmutable $today): void
    {
        $start = $today->startOfMonth();
        $month = $start->toDateString();
        $readings = DB::table('meter_readings')->where($scope)->whereNotNull('consumption_m3');
        DB::table('consumption_targets')->where($scope)->where('month_start', $month)->whereNotNull('facility_id')->orderBy('id')
            ->each(function ($target) use ($scope, $readings, $start, $month): void {
                $sum = (clone $readings)->where('facility_id', $target->facility_id)
                    ->where('read_at', '>=', $start->utc()->toIso8601String())->where('read_at', '<', $start->addMonth()->utc()->toIso8601String())->sum('consumption_m3');
                if ($sum > $target->target_m3) {
                    $this->insert($scope, $target->facility_id, 'target_exceeded', "target:{$target->id}:{$month}", 'preventive', 'Meta de consumo excedida');
                }
            });
        DB::table('meters')->where($scope)->where('is_active', true)->orderBy('id')->each(function ($meter) use ($scope, $readings, $today): void {
            $query = (clone $readings)->where('meter_id', $meter->id)->where('read_at', '<', $today->addDay()->utc()->toIso8601String());
            $latest = (clone $query)->orderByDesc('read_at')->limit(4)->get();
            $last = $latest->first();
            $extra = ['meter_id' => $meter->id];
            if ($last && CarbonImmutable::parse($last->read_at)->lt($today->subDays(7))) {
                $this->insert($scope, $meter->facility_id, 'meter_stale', 'stale:'.$last->id, 'preventive', 'Medidor sin lectura reciente', $extra);
            }
            if ($latest->count() < 4) {
                return;
            }
            $durations = [];
            foreach ($latest->take(3) as $index => $row) {
                $seconds = CarbonImmutable::parse($latest[$index + 1]->read_at)->diffInSeconds(CarbonImmutable::parse($row->read_at));
                $durations[] = $seconds > 0 ? $row->consumption_m3 / $seconds : 0;
            }
            $baseline = ($durations[1] + $durations[2]) / 2;
            if ($baseline > 0 && $durations[0] > 1.5 * $baseline) {
                $this->insert($scope, $meter->facility_id, 'unusual_consumption', 'unusual:'.$last->id, 'preventive', 'Consumo por encima de la referencia reciente', $extra);
            }
            if ($durations[2] > 0 && $durations[1] > 1.5 * $durations[2] && $durations[0] > 1.5 * $durations[2]) {
                $this->insert($scope, $meter->facility_id, 'possible_leak', 'leak:'.$last->id, 'high', 'Posible fuga · requiere revisión', $extra);
            }
        });
    }

    private function insert(array $scope, int $facility, string $type, string $key, string $priority, string $title, array $extra = []): void
    {
        DB::table('alerts')->insertOrIgnore($scope + [
            'facility_id' => $facility, 'alert_type' => $type, 'rule_key' => $key, 'priority' => $priority, 'title' => $title,
        ] + $extra);
    }
}
