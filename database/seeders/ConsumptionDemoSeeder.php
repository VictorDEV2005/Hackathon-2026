<?php

namespace Database\Seeders;

use App\Models\ConsumptionTarget;
use App\Models\Facility;
use App\Models\FacilityArea;
use App\Models\Meter;
use App\Models\MeterReading;
use App\Models\Organization;
use App\Models\User;
use App\Models\WaterRate;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ConsumptionDemoSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::query()->firstOrCreate(
            ['slug' => 'grupo-hidrosur'],
            ['name' => 'Grupo Industrial Hidrosur S.A. de C.V.']
        );

        $user = User::query()->firstOrCreate(
            ['email' => 'gerencia@hidrosur.mx'],
            [
                'name' => 'Ana Sofía Morales',
                'password' => Hash::make('Password123!'),
            ]
        );

        $organization->users()->syncWithoutDetaching([
            $user->id => ['role' => 'manager'],
        ]);

        $plantaNorte = Facility::query()->firstOrCreate(
            ['organization_id' => $organization->id, 'name' => 'Planta Norte'],
            [
                'type' => 'Fábrica',
                'location' => 'Querétaro, Qro.',
                'responsible_name' => 'Ing. Carlos Mendoza',
            ]
        );

        $plantaSur = Facility::query()->firstOrCreate(
            ['organization_id' => $organization->id, 'name' => 'Planta Sur'],
            [
                'type' => 'Planta de tratamiento',
                'location' => 'Puebla, Pue.',
                'responsible_name' => 'Ing. Valeria Ruiz',
            ]
        );

        $areaProduccion = FacilityArea::query()->firstOrCreate([
            'facility_id' => $plantaNorte->id,
            'name' => 'Línea de Enfriamiento',
        ]);

        $areaCalderas = FacilityArea::query()->firstOrCreate([
            'facility_id' => $plantaNorte->id,
            'name' => 'Casa de Calderas',
        ]);

        $areaTratamiento = FacilityArea::query()->firstOrCreate([
            'facility_id' => $plantaSur->id,
            'name' => 'Reactor Biológico',
        ]);

        $meter1 = Meter::query()->firstOrCreate(
            ['code' => 'MED-PN-01'],
            [
                'facility_id' => $plantaNorte->id,
                'facility_area_id' => $areaProduccion->id,
                'name' => 'Medidor Principal Enfriamiento',
                'type' => 'cumulative',
                'unit' => 'm3',
                'status' => 'active',
                'capture_method' => 'manual',
            ]
        );

        $meter2 = Meter::query()->firstOrCreate(
            ['code' => 'MED-PN-02'],
            [
                'facility_id' => $plantaNorte->id,
                'facility_area_id' => $areaCalderas->id,
                'name' => 'Medidor Alimentación Calderas',
                'type' => 'cumulative',
                'unit' => 'm3',
                'status' => 'active',
                'capture_method' => 'manual',
            ]
        );

        $meter3 = Meter::query()->firstOrCreate(
            ['code' => 'MED-PS-01'],
            [
                'facility_id' => $plantaSur->id,
                'facility_area_id' => $areaTratamiento->id,
                'name' => 'Medidor Caudal Entrada',
                'type' => 'cumulative',
                'unit' => 'm3',
                'status' => 'active',
                'capture_method' => 'manual',
            ]
        );

        $currentMonth = Carbon::now()->startOfMonth();
        $previousMonth = $currentMonth->copy()->subMonth();

        WaterRate::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'facility_id' => null,
                'valid_from' => $previousMonth->toDateString(),
            ],
            [
                'rate_per_m3' => 20.00,
                'currency' => 'MXN',
                'valid_to' => null,
            ]
        );

        ConsumptionTarget::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'facility_id' => null,
                'period_month' => $currentMonth->format('Y-m'),
            ],
            ['target_volume_m3' => 1500.00]
        );

        ConsumptionTarget::query()->firstOrCreate(
            [
                'organization_id' => $organization->id,
                'facility_id' => $plantaNorte->id,
                'period_month' => $currentMonth->format('Y-m'),
            ],
            ['target_volume_m3' => 950.00]
        );

        if (MeterReading::query()->count() === 0) {
            $sampleDays = [2, 6, 10, 14, 18, 22, 26];
            $acc1 = 4200.0;
            $acc2 = 1800.0;
            $acc3 = 3100.0;

            foreach ($sampleDays as $index => $day) {
                $c1 = 68 + ($index * 4);
                $acc1 += $c1;
                MeterReading::query()->create([
                    'meter_id' => $meter1->id,
                    'recorded_at' => $previousMonth->copy()->day($day)->setHour(9),
                    'reading_value' => $acc1,
                    'consumption_value' => $c1,
                    'unit' => 'm3',
                    'source' => 'manual',
                ]);

                $c2 = 42 + ($index * 3);
                $acc2 += $c2;
                MeterReading::query()->create([
                    'meter_id' => $meter2->id,
                    'recorded_at' => $previousMonth->copy()->day($day)->setHour(9),
                    'reading_value' => $acc2,
                    'consumption_value' => $c2,
                    'unit' => 'm3',
                    'source' => 'manual',
                ]);

                $c3 = 55 + ($index * 2);
                $acc3 += $c3;
                MeterReading::query()->create([
                    'meter_id' => $meter3->id,
                    'recorded_at' => $previousMonth->copy()->day($day)->setHour(10),
                    'reading_value' => $acc3,
                    'consumption_value' => $c3,
                    'unit' => 'm3',
                    'source' => 'manual',
                ]);
            }

            foreach ($sampleDays as $index => $day) {
                if ($day > Carbon::now()->day && $currentMonth->isCurrentMonth()) {
                    continue;
                }

                $c1 = 64 + ($index * 3);
                $acc1 += $c1;
                MeterReading::query()->create([
                    'meter_id' => $meter1->id,
                    'recorded_at' => $currentMonth->copy()->day($day)->setHour(9),
                    'reading_value' => $acc1,
                    'consumption_value' => $c1,
                    'unit' => 'm3',
                    'source' => 'manual',
                ]);

                $c2 = 39 + ($index * 2);
                $acc2 += $c2;
                MeterReading::query()->create([
                    'meter_id' => $meter2->id,
                    'recorded_at' => $currentMonth->copy()->day($day)->setHour(9),
                    'reading_value' => $acc2,
                    'consumption_value' => $c2,
                    'unit' => 'm3',
                    'source' => 'manual',
                ]);

                $c3 = 50 + ($index * 3);
                $acc3 += $c3;
                MeterReading::query()->create([
                    'meter_id' => $meter3->id,
                    'recorded_at' => $currentMonth->copy()->day($day)->setHour(10),
                    'reading_value' => $acc3,
                    'consumption_value' => $c3,
                    'unit' => 'm3',
                    'source' => 'manual',
                ]);
            }
        }
    }
}