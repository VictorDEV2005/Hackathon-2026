<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\Meter;
use App\Models\MeterReading;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Concerns\SeedsMeters;
use Tests\TestCase;

class MeterTest extends TestCase
{
    use RefreshDatabase, SeedsMeters;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMeters();
    }

    public function test_the_inventory_lists_meters_with_their_last_reading(): void
    {
        $this->get('/prototipo/medidores')
            ->assertOk()
            ->assertSee('Inventario')
            ->assertSee('MED-001')
            ->assertSee('Planta Norte')
            ->assertSee('4.820 m³')
            ->assertSee('3.291 m³')
            ->assertSee('Medidores inteligentes')
            ->assertSee('Nuevo medidor')
            ->assertSee('Sin actualizar'); // MED-034, última lectura el 20 nov
    }

    public function test_the_meter_detail_shows_summary_and_recent_readings(): void
    {
        $this->get('/prototipo/medidores/MED-001')
            ->assertOk()
            ->assertSee('MED-001 · Principal')
            ->assertSee('Última lectura')
            ->assertSee('4.820 m³')
            ->assertSee('Lecturas recientes')
            ->assertSee('Registrar lectura')
            ->assertSee('datos por día'); // alternativa en texto de la gráfica

        $this->get('/prototipo/medidores/NOPE')->assertNotFound();
    }

    public function test_the_dashboard_is_computed_from_the_stored_readings(): void
    {
        // Noviembre: 4.820 + 3.291 + 1.053 = 9.164 m³ · octubre: 9.500 m³ · tarifa demo 20 MXN/m³.
        $this->get('/prototipo/dashboard')
            ->assertOk()
            ->assertSee('Desempeño hídrico')
            ->assertSee('Distribución por instalación')
            ->assertSee('9.164 m³')
            ->assertSee('$183.280 MXN', false)
            ->assertSee('−3,5 %')
            ->assertSee('Planta Bajío')
            ->assertSee('Registrar lectura')
            ->assertSee(route('configuration.show'), false);
    }

    public function test_the_variation_is_not_available_without_a_comparable_previous_period(): void
    {
        MeterReading::where('read_at', '<', '2026-11-01')->delete();

        $this->get('/prototipo/consumo')->assertOk()->assertSee('No disponible');
    }

    public function test_a_saved_reading_is_included_in_the_consumption_and_the_dashboard(): void
    {
        $response = $this->post('/prototipo/medidores/lecturas', $this->payload(['notes' => 'Revisión de rutina']));

        $reading = $this->latestReadingOf('MED-001');
        $response->assertRedirect(route('readings.show', $reading))->assertSessionHas('status');

        $this->assertDatabaseHas('meter_readings', [
            'id' => $reading->id,
            'value' => '4885.000',
            'previous_value' => '4820.000',
            'consumption' => '65.000',
            'is_baseline' => false,
            'notes' => 'Revisión de rutina',
        ]);

        $this->get(route('readings.show', $reading))
            ->assertOk()
            ->assertSee('Lectura registrada')
            ->assertSee('9.229 m³') // 9.164 + 65
            ->assertSee('Ver dashboard actualizado')
            ->assertSee('Consumo por área');

        $this->get('/prototipo/dashboard')->assertSee('9.229 m³');
        $this->get('/prototipo/medidores/MED-001')->assertSee('4.885 m³')->assertSee('65 m³');
    }

    public function test_dates_are_captured_in_local_time_and_stored_in_utc(): void
    {
        $this->post('/prototipo/medidores/lecturas', $this->payload())->assertSessionHasNoErrors();

        $reading = $this->latestReadingOf('MED-001');

        $this->assertSame('2026-11-30 22:30:00', $reading->read_at->format('Y-m-d H:i:s')); // UTC
        $this->assertSame('16:30', $reading->local_read_at->format('H:i'));                 // México
        $this->get('/prototipo/medidores/MED-001')->assertSee('· 16:30');
    }

    public function test_the_first_reading_is_a_baseline_without_consumption(): void
    {
        $meter = Meter::create([
            'code' => 'MED-099', 'name' => 'Nuevo',
            'facility_id' => Facility::first()->id,
        ]);

        $this->post('/prototipo/medidores/lecturas', $this->payload(['meter' => 'MED-099', 'value' => '100']))
            ->assertRedirect();

        $this->assertDatabaseHas('meter_readings', [
            'meter_id' => $meter->id, 'is_baseline' => true, 'consumption' => null, 'previous_value' => null,
        ]);

        $this->get('/prototipo/dashboard')->assertSee('9.164 m³'); // la línea base no suma consumo
    }

    public function test_a_new_baseline_allows_a_lower_value_without_consumption(): void
    {
        $this->post('/prototipo/medidores/lecturas', $this->payload([
            'value' => '12', 'baseline' => '1', 'notes' => 'Medidor sustituido',
        ]))->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertDatabaseHas('meter_readings', [
            'meter_id' => Meter::where('code', 'MED-001')->value('id'),
            'value' => '12.000', 'is_baseline' => true, 'consumption' => null, 'previous_value' => null,
            'notes' => 'Medidor sustituido',
        ]);

        $this->get('/prototipo/dashboard')->assertSee('9.164 m³'); // no suma ni resta consumo
    }

    public function test_a_new_baseline_requires_a_reason_and_still_requires_a_later_date(): void
    {
        $this->post('/prototipo/medidores/lecturas', $this->payload(['value' => '12', 'baseline' => '1']))
            ->assertSessionHasErrors(['notes' => 'Explica el motivo de la nueva línea base (reinicio o sustitución).']);

        $this->post('/prototipo/medidores/lecturas', $this->payload([
            'value' => '12', 'baseline' => '1', 'notes' => 'Reinicio', 'read_at' => '2026-11-30T08:00',
        ]))->assertSessionHasErrors('read_at');

        $this->assertDatabaseCount('meter_readings', self::SEEDED_READINGS);
    }

    public function test_the_value_accepts_thousands_separators_and_comma_decimals(): void
    {
        // "4.866" son 4.866 m³ (punto de miles), no 4,866.
        $this->post('/prototipo/medidores/lecturas', $this->payload(['value' => '4.866']))->assertSessionHasNoErrors();

        $this->assertSame('4866.000', $this->latestReadingOf('MED-001')->value);
        $this->assertSame('46.000', $this->latestReadingOf('MED-001')->consumption);

        $this->travelTo('2026-11-30 23:30:00');
        $this->post('/prototipo/medidores/lecturas', $this->payload(['value' => '4.866,5', 'read_at' => '2026-11-30T17:00']))
            ->assertSessionHasNoErrors();

        $this->assertSame('4866.500', $this->latestReadingOf('MED-001')->value);
    }

    public function test_required_fields_and_invalid_numbers_return_spanish_messages(): void
    {
        $this->from('/prototipo/medidores/MED-001')
            ->post('/prototipo/medidores/lecturas', ['meter' => 'MED-001'])
            ->assertSessionHasErrors([
                'read_at' => 'Indica la fecha y hora de la lectura.',
                'value' => 'Ingresa la lectura actual del medidor.',
            ]);

        $this->post('/prototipo/medidores/lecturas', $this->payload(['value' => 'abc']))
            ->assertSessionHasErrors(['value' => 'Escribe un número válido, por ejemplo 4.885 o 4.885,5.']);

        $this->post('/prototipo/medidores/lecturas', $this->payload(['value' => '-5']))
            ->assertSessionHasErrors('value');

        $this->post('/prototipo/medidores/lecturas', $this->payload(['value' => '4885,1234']))
            ->assertSessionHasErrors(['value' => 'Usa como máximo 3 decimales.']);
    }

    public function test_the_form_marks_required_fields_and_the_success_message_is_shown(): void
    {
        $this->get('/prototipo/medidores/MED-001')
            ->assertOk()
            ->assertSee('Campo obligatorio')
            ->assertSee('data-error-for="value"', false);

        $this->followingRedirects()
            ->post('/prototipo/medidores/lecturas', $this->payload())
            ->assertOk()
            ->assertSee('Lectura de MED-001 guardada. Consumo calculado: 65 m³.');
    }

    public function test_a_failed_reading_from_the_dashboard_returns_there_with_errors(): void
    {
        $this->from('/prototipo/dashboard')
            ->post('/prototipo/medidores/lecturas', $this->payload(['value' => '1']))
            ->assertRedirect('/prototipo/dashboard')
            ->assertSessionHasErrors('value');
    }

    public function test_a_lower_value_is_rejected_and_nothing_is_saved(): void
    {
        $this->post('/prototipo/medidores/lecturas', $this->payload(['value' => '4800']))
            ->assertSessionHasErrors('value');

        $this->assertDatabaseCount('meter_readings', self::SEEDED_READINGS);
    }

    public function test_a_date_that_does_not_advance_is_rejected(): void
    {
        $this->post('/prototipo/medidores/lecturas', $this->payload(['read_at' => '2026-11-30T08:00']))
            ->assertSessionHasErrors('read_at');

        $this->assertDatabaseCount('meter_readings', self::SEEDED_READINGS);
    }

    public function test_future_dates_and_unknown_meters_are_rejected(): void
    {
        $this->post('/prototipo/medidores/lecturas', $this->payload(['read_at' => '2026-12-05T10:00']))
            ->assertSessionHasErrors('read_at');

        $this->post('/prototipo/medidores/lecturas', $this->payload(['meter' => 'NOPE']))
            ->assertSessionHasErrors('meter');
    }

    public function test_evidence_is_stored_privately_and_downloadable_via_route(): void
    {
        Storage::fake('local');

        $this->post('/prototipo/medidores/lecturas', $this->payload([
            'evidence' => UploadedFile::fake()->image('lectura.jpg'),
        ]))->assertRedirect();

        $reading = $this->latestReadingOf('MED-001');

        Storage::disk('local')->assertExists($reading->evidence_path);
        $this->get(route('readings.evidence', $reading))->assertOk();
    }

    public function test_rejected_reading_does_not_leave_the_uploaded_file(): void
    {
        Storage::fake('local');

        $this->post('/prototipo/medidores/lecturas', $this->payload([
            'value' => '1',
            'evidence' => UploadedFile::fake()->image('lectura.jpg'),
        ]))->assertSessionHasErrors('value');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_evidence_route_is_404_without_a_file(): void
    {
        $this->get(route('readings.evidence', $this->latestReadingOf('MED-001')))->assertNotFound();
    }
}
