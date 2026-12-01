<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Meter;
use App\Models\Organization;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Datos ficticios del prototipo (Figma "HM · 05 · Medidores").
 *
 * Cada medidor se reinició el 1 de noviembre (nueva línea base en 0), así que su lectura
 * acumulada de noviembre coincide con su consumo del mes. Octubre queda como periodo anterior.
 * Es un seeder de demostración: reemplaza las lecturas de estos tres medidores.
 */
class MeterSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            ['facility' => 'Planta Norte', 'area' => 'Producción', 'code' => 'MED-001', 'name' => 'Principal', 'october' => 4100, 'november' => 4820, 'last_day' => 30],
            ['facility' => 'Planta Bajío', 'area' => 'Producción', 'code' => 'MED-021', 'name' => 'Entrada', 'october' => 3950, 'november' => 3291, 'last_day' => 28],
            ['facility' => 'Centro Logístico', 'area' => 'Servicios', 'code' => 'MED-034', 'name' => 'Servicios', 'october' => 1450, 'november' => 1053, 'last_day' => 20],
        ];

        $organization = Organization::firstOrCreate(['name' => config('hydromap.company')]);

        foreach ($catalog as $row) {
            $facility = Facility::updateOrCreate(['name' => $row['facility']], ['organization_id' => $organization->id]);
            $area = $facility->areas()->firstOrCreate(['name' => $row['area']]);

            $meter = Meter::updateOrCreate(['code' => $row['code']], [
                'name' => $row['name'],
                'facility_id' => $facility->id,
                'facility_area_id' => $area->id,
            ]);

            $meter->readings()->delete();

            // Octubre: línea base y cuatro lecturas semanales.
            $this->baseline($meter, '2026-10-01 00:00');
            $this->series($meter, [
                '2026-10-08 08:00', '2026-10-15 08:00', '2026-10-22 08:00', '2026-10-31 08:00',
            ], $row['october']);

            // Noviembre: reinicio del medidor y una lectura diaria.
            $this->baseline($meter, '2026-11-01 00:00');
            $this->series($meter, array_map(
                fn (int $day) => sprintf('2026-11-%02d 08:00', $day),
                range(1, $row['last_day']),
            ), $row['november']);
        }
    }

    private function baseline(Meter $meter, string $readAt): void
    {
        $meter->readings()->create([
            'read_at' => Format::toUtc($readAt),
            'value' => 0,
            'unit' => 'm3',
            'source' => 'manual',
            'notes' => 'Línea base (instalación o reinicio del medidor)',
            'is_baseline' => true,
        ]);
    }

    /** Reparte $total entre las fechas con una curva diaria irregular pero determinista. */
    private function series(Meter $meter, array $dates, int $total): void
    {
        $weights = [];
        foreach ($dates as $i => $date) {
            $d = CarbonImmutable::parse($date)->day;
            $weights[$i] = 1 + 0.25 * sin($d * 0.9) + 0.15 * cos($d * 2.3);
        }

        $sum = array_sum($weights);
        $amounts = array_map(fn (float $w) => (int) round($total * $w / $sum), $weights);
        $amounts[array_key_last($amounts)] += $total - array_sum($amounts);

        $value = 0;
        foreach ($dates as $i => $date) {
            $previous = $value;
            $value += $amounts[$i];

            $meter->readings()->create([
                'read_at' => Format::toUtc($date),
                'value' => $value,
                'previous_value' => $previous,
                'consumption' => $amounts[$i],
                'unit' => 'm3',
                'source' => 'manual',
                'is_baseline' => false,
            ]);
        }
    }
}
