<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Datos ficticios del prototipo de medidores (MED-001, MED-021 y MED-034) para Grupo Horizonte.
 *
 * Cada medidor se reinició el 1 de noviembre (nueva línea base en 0), así que su lectura acumulada
 * de noviembre coincide con su consumo del mes. Octubre queda como periodo anterior comparable.
 * Las horas locales se guardan en UTC según la zona horaria de la organización.
 * Reemplaza las lecturas de estos tres medidores; es seguro volver a ejecutarlo.
 */
class MeterDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(HidroMapDemoSeeder::class);
        $db = DB::connection('pgsql');

        $db->transaction(function () use ($db): void {
            $organization = $db->table('organizations')->where('slug', 'demo-horizonte')->first();
            if (! $organization) {
                throw new RuntimeException('Falta la organización de demostración demo-horizonte.');
            }
            $author = $db->table('organization_user')->join('users', 'users.id', '=', 'organization_user.user_id')
                ->where('organization_id', $organization->id)->where('role', 'admin')->value('users.id');

            $catalog = [
                ['facility' => 'NORTE', 'name' => 'Planta Norte', 'area' => 'Producción', 'code' => 'MED-001', 'meter' => 'Principal', 'october' => 4100, 'november' => 4820, 'last_day' => 30],
                ['facility' => 'BAJIO', 'name' => 'Planta Bajío', 'area' => 'Producción', 'code' => 'MED-021', 'meter' => 'Entrada', 'october' => 3950, 'november' => 3291, 'last_day' => 28],
                ['facility' => 'LOGISTICO', 'name' => 'Centro Logístico', 'area' => 'Servicios', 'code' => 'MED-034', 'meter' => 'Servicios', 'october' => 1450, 'november' => 1053, 'last_day' => 20],
            ];

            foreach ($catalog as $row) {
                $scope = $this->inventory($db, $organization->id, $author, $row);
                $db->table('meter_readings')->where($scope)->delete();

                $this->reading($db, $scope, $author, $organization->timezone, '2026-10-01 00:00', 0, null, 'initial');
                $this->series($db, $scope, $author, $organization->timezone, [
                    '2026-10-08 08:00', '2026-10-15 08:00', '2026-10-22 08:00', '2026-10-31 08:00',
                ], $row['october'], 0);

                $this->reading($db, $scope, $author, $organization->timezone, '2026-11-01 00:00', 0, null, 'reset');
                $this->series($db, $scope, $author, $organization->timezone, array_map(
                    fn (int $day) => sprintf('2026-11-%02d 08:00', $day),
                    range(1, $row['last_day']),
                ), $row['november'], 0);
            }

            // Meta mensual y tarifa de la empresa para que el dashboard muestre avance y costo.
            $company = ['organization_id' => $organization->id];
            $db->table('consumption_targets')->insertOrIgnore($company + ['facility_id' => null, 'month_start' => '2026-11-01', 'target_m3' => 13500]);
            $db->table('water_rates')->insertOrIgnore($company + ['facility_id' => null, 'effective_from' => '2026-10-01', 'currency' => 'MXN', 'amount_per_m3' => 20]);
        });
    }

    /** Crea la instalación, el área y el medidor si faltan y devuelve su alcance. */
    private function inventory(Connection $db, int $organization, int $author, array $row): array
    {
        $db->table('facilities')->insertOrIgnore([
            'organization_id' => $organization, 'code' => $row['facility'], 'name' => $row['name'],
            'facility_type' => 'factory', 'responsible_user_id' => $author,
        ]);
        $facility = (int) $db->table('facilities')->where('organization_id', $organization)->where('code', $row['facility'])->value('id');
        $facilityScope = ['organization_id' => $organization, 'facility_id' => $facility];
        $db->table('facility_areas')->insertOrIgnore($facilityScope + ['name' => $row['area']]);
        $area = $db->table('facility_areas')->where($facilityScope)->where('name', $row['area'])->value('id');
        $db->table('meters')->insertOrIgnore($facilityScope + [
            'code' => $row['code'], 'name' => $row['meter'], 'unit' => 'm3', 'area_id' => $area,
        ]);
        $meter = (int) $db->table('meters')->where($facilityScope)->where('code', $row['code'])->value('id');

        return $facilityScope + ['meter_id' => $meter];
    }

    private function reading(Connection $db, array $scope, int $author, string $zone, string $local, int|float $value, ?int $consumption, ?string $baseline): void
    {
        $db->table('meter_readings')->insert($scope + [
            'recorded_by' => $author,
            'read_at' => CarbonImmutable::parse($local, $zone)->utc()->toIso8601String(),
            'reading_value' => $value,
            'consumption_m3' => $consumption,
            'is_baseline' => $baseline !== null,
            'baseline_reason' => $baseline,
            'notes' => $baseline === null ? null : 'Línea base (instalación o reinicio del medidor)',
        ]);
    }

    /** Reparte $total entre las fechas con una curva irregular pero determinista. */
    private function series(Connection $db, array $scope, int $author, string $zone, array $dates, int $total, int $value): void
    {
        $weights = [];
        foreach ($dates as $i => $date) {
            $day = (int) substr($date, 8, 2);
            $weights[$i] = 1 + 0.25 * sin($day * 0.9) + 0.15 * cos($day * 2.3);
        }

        $sum = array_sum($weights);
        $amounts = array_map(fn (float $weight) => (int) round($total * $weight / $sum), $weights);
        $amounts[array_key_last($amounts)] += $total - array_sum($amounts);

        foreach ($dates as $i => $date) {
            $value += $amounts[$i];
            $this->reading($db, $scope, $author, $zone, $date, $value, $amounts[$i], null);
        }
    }
}
