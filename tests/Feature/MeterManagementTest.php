<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsMeters;
use Tests\TestCase;

class MeterManagementTest extends TestCase
{
    use RefreshDatabase, SeedsMeters;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMeters();
    }

    private function meterData(array $overrides = []): array
    {
        return array_merge([
            'code' => 'med-050',
            'name' => 'Riego jardín',
            'facility_id' => Facility::where('name', 'Planta Norte')->value('id'),
            'status' => 'active',
        ], $overrides);
    }

    public function test_a_meter_can_be_created_with_a_new_area(): void
    {
        $this->get('/prototipo/medidores/nuevo')->assertOk()->assertSee('Campo obligatorio')->assertSee('Crear medidor');

        $this->post('/prototipo/medidores', $this->meterData(['new_area' => 'Riego']))
            ->assertRedirect(route('meters.show', 'MED-050'))
            ->assertSessionHas('status', 'Medidor MED-050 creado.');

        $meter = Meter::where('code', 'MED-050')->firstOrFail(); // el código se normaliza a mayúsculas
        $this->assertSame('Riego', $meter->area->name);
        $this->assertSame('m3', $meter->fresh()->unit);
        $this->get('/prototipo/medidores')->assertSee('MED-050 · Riego jardín');
    }

    public function test_creation_validates_with_spanish_messages(): void
    {
        $this->post('/prototipo/medidores', [])
            ->assertSessionHasErrors([
                'code' => 'Ingresa el identificador del medidor.',
                'name' => 'Ingresa el nombre del medidor.',
                'facility_id' => 'Selecciona la instalación.',
                'status' => 'Selecciona el estado.',
            ]);

        $this->post('/prototipo/medidores', $this->meterData(['code' => 'MED-001']))
            ->assertSessionHasErrors(['code' => 'Ya existe un medidor con ese identificador.']);

        $this->post('/prototipo/medidores', $this->meterData(['code' => 'MED 5!']))
            ->assertSessionHasErrors('code');

        $this->post('/prototipo/medidores', $this->meterData(['status' => 'otro']))
            ->assertSessionHasErrors('status');
    }

    public function test_an_area_must_belong_to_the_selected_facility(): void
    {
        $foreignArea = Facility::where('name', 'Centro Logístico')->firstOrFail()->areas()->firstOrFail();

        $this->post('/prototipo/medidores', $this->meterData(['facility_area_id' => $foreignArea->id]))
            ->assertSessionHasErrors(['facility_area_id' => 'El área no pertenece a la instalación.']);
    }

    public function test_a_meter_can_be_edited_and_deactivated_and_then_rejects_readings(): void
    {
        $this->get('/prototipo/medidores/MED-001/editar')->assertOk()->assertSee('Guardar cambios')->assertSee('La instalación no se puede cambiar');

        $this->put('/prototipo/medidores/MED-001', ['code' => 'MED-001', 'name' => 'Entrada principal', 'status' => 'inactive'])
            ->assertRedirect(route('meters.show', 'MED-001'))
            ->assertSessionHas('status', 'Medidor MED-001 actualizado.');

        $this->assertSame('Entrada principal', Meter::where('code', 'MED-001')->value('name'));

        $this->get('/prototipo/medidores')->assertSee('Inactivo');
        $this->get('/prototipo/medidores/MED-001')->assertSee('inactivo y no admite nuevas lecturas');

        $this->post('/prototipo/medidores/lecturas', $this->payload())
            ->assertSessionHasErrors(['meter' => 'El medidor seleccionado no existe o está inactivo.']);

        $this->assertDatabaseCount('meter_readings', self::SEEDED_READINGS);
    }

    public function test_editing_keeps_the_facility_and_allows_the_same_code(): void
    {
        $original = Meter::where('code', 'MED-021')->firstOrFail();
        $other = Facility::where('name', 'Planta Norte')->value('id');

        $this->put('/prototipo/medidores/MED-021', [
            'code' => 'MED-021', 'name' => 'Entrada', 'status' => 'active', 'facility_id' => $other,
        ])->assertSessionHasNoErrors();

        $this->assertSame($original->facility_id, $original->fresh()->facility_id);

        $this->put('/prototipo/medidores/MED-021', ['code' => 'MED-001', 'name' => 'Entrada', 'status' => 'active'])
            ->assertSessionHasErrors('code');
    }

    public function test_another_organization_cannot_see_or_change_these_meters(): void
    {
        Storage::fake('local');
        $this->post('/prototipo/medidores/lecturas', $this->payload(['evidence' => UploadedFile::fake()->image('a.jpg')]));
        $reading = $this->latestReadingOf('MED-001');

        $this->flushSession();
        $this->actingAs($this->otherOrganizationUser());

        $this->get('/prototipo/medidores')->assertOk()->assertDontSee('MED-001')->assertSee('Aún no hay medidores');
        $this->get('/prototipo/medidores/MED-001')->assertNotFound();
        $this->get('/prototipo/medidores/MED-001/editar')->assertNotFound();
        $this->put('/prototipo/medidores/MED-001', ['code' => 'MED-001', 'name' => 'X', 'status' => 'active'])->assertNotFound();
        $this->get(route('readings.show', $reading))->assertNotFound();
        $this->get(route('readings.evidence', $reading))->assertNotFound();
        $this->get('/prototipo/medidores/historial')->assertOk()->assertDontSee('MED-001');
        $this->get('/prototipo/dashboard')->assertOk()->assertDontSee('Planta Bajío');

        $this->post('/prototipo/medidores/lecturas', $this->payload(['value' => '5000', 'read_at' => '2026-11-30T16:30']))
            ->assertSessionHasErrors('meter');

        $this->post('/prototipo/medidores', $this->meterData())->assertSessionHasErrors('facility_id');

        $this->assertDatabaseMissing('meters', ['code' => 'MED-050']);
    }

    public function test_a_user_without_organization_sees_nothing(): void
    {
        $this->actingAs(User::factory()->create(['organization_id' => null]));

        $this->get('/prototipo/medidores')->assertOk()->assertDontSee('MED-001');
        $this->get('/prototipo/medidores/MED-001')->assertNotFound();
    }

    public function test_a_user_of_the_same_organization_keeps_access(): void
    {
        $organizationId = Facility::first()->organization_id;
        $this->actingAs(User::factory()->create(['organization_id' => $organizationId]));

        $this->get('/prototipo/medidores/MED-001')->assertOk();
        $this->post('/prototipo/medidores/lecturas', $this->payload())->assertSessionHasNoErrors();
    }
}
