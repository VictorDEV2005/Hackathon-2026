<?php

namespace Tests\Feature;

use App\Models\ConsumptionTarget;
use App\Models\Facility;
use App\Models\FacilityArea;
use App\Models\Meter;
use App\Models\MeterReading;
use App\Models\Organization;
use App\Models\User;
use App\Models\WaterRate;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardConsumptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_calculates_consumption_cost_and_target_progress(): void
    {
        $organization = Organization::query()->create(['name' => 'Empresa A', 'slug' => 'empresa-a']);
        $user = User::factory()->create();
        $organization->users()->attach($user->id, ['role' => 'manager']);

        $facility = Facility::query()->create([
            'organization_id' => $organization->id,
            'name' => 'Planta Norte',
            'type' => 'Fábrica',
            'location' => 'Querétaro',
            'responsible_name' => 'Ing. Pérez',
        ]);

        $area = FacilityArea::query()->create([
            'facility_id' => $facility->id,
            'name' => 'Calderas',
        ]);

        $meter = Meter::query()->create([
            'facility_id' => $facility->id,
            'facility_area_id' => $area->id,
            'code' => 'M-100',
            'name' => 'Medidor 1',
        ]);

        $month = Carbon::now()->startOfMonth();

        MeterReading::query()->create([
            'meter_id' => $meter->id,
            'recorded_at' => $month->copy()->day(2),
            'reading_value' => 4885.00,
            'consumption_value' => 65.00,
        ]);

        WaterRate::query()->create([
            'organization_id' => $organization->id,
            'facility_id' => null,
            'rate_per_m3' => 20.00,
            'currency' => 'MXN',
            'valid_from' => $month->toDateString(),
        ]);

        ConsumptionTarget::query()->create([
            'organization_id' => $organization->id,
            'facility_id' => $facility->id,
            'period_month' => $month->format('Y-m'),
            'target_volume_m3' => 130.00,
        ]);

        $response = $this->actingAs($user)->get('/dashboard?facility_id=' . $facility->id . '&period=' . $month->format('Y-m'));

        $response->assertOk();
        $response->assertSee('65.00');
        $response->assertSee('1,300.00');
        $response->assertSee('50.0%');
        $response->assertSee('No disponible');
    }

    public function test_user_cannot_view_facility_from_another_organization(): void
    {
        $orgA = Organization::query()->create(['name' => 'Empresa A', 'slug' => 'empresa-a']);
        $orgB = Organization::query()->create(['name' => 'Empresa B', 'slug' => 'empresa-b']);

        $userA = User::factory()->create();
        $orgA->users()->attach($userA->id, ['role' => 'manager']);

        $foreignFacility = Facility::query()->create([
            'organization_id' => $orgB->id,
            'name' => 'Planta Ajena',
            'type' => 'Hotel',
            'location' => 'CDMX',
            'responsible_name' => 'Ing. López',
        ]);

        $response = $this->actingAs($userA)->get('/dashboard?facility_id=' . $foreignFacility->id);

        $response->assertForbidden();
    }
}