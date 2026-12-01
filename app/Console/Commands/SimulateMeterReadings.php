<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SimulateMeterReadings extends Command
{
    protected $signature = 'hidromap:simulate-meter
        {--company=demo-horizonte : Código de la empresa de demostración}
        {--facility=NORTE : Código de la instalación}
        {--meter=MED-001 : Código del medidor}
        {--interval=5 : Segundos entre lecturas}
        {--count=10 : Número de lecturas, 0 para ejecutar hasta Ctrl+C}
        {--spike-every=5 : Generar un pico cada N lecturas, 0 para desactivarlo}
        {--dry-run : Mostrar lecturas sin guardarlas}';

    protected $description = 'Simula lecturas automáticas de un medidor de demostración';

    public function handle(): int
    {
        $company = $this->option('company');
        $interval = filter_var($this->option('interval'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $count = filter_var($this->option('count'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $spikeEvery = filter_var($this->option('spike-every'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

        if (! in_array($company, ['demo-horizonte', 'demo-claragua'], true)) {
            $this->error('Selecciona una empresa de demostración.');

            return self::INVALID;
        }

        if ($interval === false || $count === false || $spikeEvery === false) {
            $this->error('Usa un intervalo entero positivo y cantidades enteras no negativas.');

            return self::INVALID;
        }

        $db = DB::connection('pgsql');
        $meter = $db->table('meters as m')
            ->join('organizations as o', 'o.id', '=', 'm.organization_id')
            ->join('facilities as f', 'f.id', '=', 'm.facility_id')
            ->where('o.slug', $company)
            ->where('f.code', $this->option('facility'))
            ->where('m.code', $this->option('meter'))
            ->where('f.is_active', true)
            ->where('m.is_active', true)
            ->first(['m.id', 'm.organization_id', 'm.facility_id', 'm.unit', 'm.code', 'f.name as facility']);

        if (! $meter) {
            $this->error('Medidor activo no encontrado. Verifica los códigos o carga HidroMapDemoSeeder.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $mode = $dryRun ? 'PRUEBA' : 'SUPABASE / POSTGRESQL';
        $this->info("{$mode} · {$meter->facility} · {$meter->code}");
        $preview = null;
        $sequence = 1;

        while (true) {
            $spike = $spikeEvery > 0 && $sequence % $spikeEvery === 0;
            $liters = $spike ? random_int(180, 350) : random_int(10, 45);
            $consumption = sprintf('%d.%03d', intdiv($liters, 1000), $liters % 1000);
            $reading = $this->reading($db, $meter, $liters, $consumption, $spike, $dryRun, $preview);
            $preview = $dryRun ? $reading->value : null;

            $state = $spike ? 'PICO' : 'NORMAL';
            $this->line("{$reading->read_at} · {$state} · +{$consumption} m³ · acumulado {$reading->value} {$meter->unit}");

            if ($count > 0 && $sequence >= $count) {
                return self::SUCCESS;
            }

            $sequence++;
            sleep($interval);
        }
    }

    private function reading(
        Connection $db,
        object $meter,
        int $liters,
        string $consumption,
        bool $spike,
        bool $dryRun,
        ?string $preview,
    ): object {
        return $db->transaction(function () use ($db, $meter, $liters, $consumption, $spike, $dryRun, $preview): object {
            $scope = [
                'organization_id' => $meter->organization_id,
                'facility_id' => $meter->facility_id,
            ];

            if (! $dryRun && ! $db->table('meters')->where($scope)->where('id', $meter->id)
                ->where('is_active', true)->lockForUpdate()->first(['id'])) {
                throw new RuntimeException('El medidor de demostración dejó de estar activo.');
            }

            $scope['meter_id'] = $meter->id;
            $latest = $db->table('meter_readings')->where($scope)->orderByDesc('read_at')->first(['reading_value', 'read_at']);

            if (! $latest) {
                throw new RuntimeException('El medidor necesita una lectura base. Ejecuta HidroMapDemoSeeder.');
            }

            $time = $db->selectOne(
                'SELECT observed_at::text AS read_at, observed_at > CAST(? AS timestamptz) AS is_newer
                 FROM (SELECT clock_timestamp() AS observed_at) AS clock',
                [$latest->read_at],
            );

            if (! $time->is_newer) {
                throw new RuntimeException('La última lectura está en el futuro o coincide con la hora actual de PostgreSQL.');
            }

            $increment = $meter->unit === 'L' ? (string) $liters : $consumption;
            $reading = $db->selectOne(
                'SELECT CAST(CAST(? AS numeric) + CAST(? AS numeric) AS numeric(18, 6))::text AS value',
                [$preview ?? $latest->reading_value, $increment],
            );
            $reading->read_at = $time->read_at;

            if (! $dryRun) {
                $db->table('meter_readings')->insert($scope + [
                    'read_at' => $reading->read_at,
                    'reading_value' => $reading->value,
                    'consumption_m3' => $consumption,
                    'source' => 'automatic',
                    'external_event_id' => 'sim-iot-'.Str::uuid(),
                    'notes' => $spike ? 'Simulador IoT · pico de consumo' : 'Simulador IoT · consumo normal',
                ]);
            }

            return $reading;
        });
    }
}
