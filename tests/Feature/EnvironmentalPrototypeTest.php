<?php

namespace Tests\Feature;

use App\Models\User;
use App\Policies\EnvironmentalPolicy;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EnvironmentalPrototypeTest extends TestCase
{
    public function test_environmental_pages_expose_the_authenticated_forms(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->make());
        $this->partialMock(EnvironmentalPolicy::class)->shouldReceive('membership')->andReturn((object) ['role' => 'admin', 'facility_scope' => 'all']);

        $pages = [
            'aguas-residuales' => ['point', 'sampling', 'measurement'],
            'cumplimiento' => ['criterion'],
            'laboratorios' => ['laboratory', 'study', 'report'],
        ];

        foreach ($pages as $section => $forms) {
            $response = $this->get(route('prototype.show', $section))
                ->assertOk()
                ->assertSee('Cerrar sesión')
                ->assertSee('data-environment="'.$section.'"', false);

            foreach ($forms as $form) {
                $response->assertSee('data-environment-form="'.$form.'"', false);
            }
        }
    }

    public function test_operator_sees_capture_forms_without_administrative_actions(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->make());
        $this->partialMock(EnvironmentalPolicy::class)->shouldReceive('membership')->andReturn((object) ['role' => 'operator', 'facility_scope' => 'assigned']);

        $this->get(route('prototype.show', 'aguas-residuales'))->assertOk()->assertSee('Registrar medición')
            ->assertDontSee('Registrar o editar punto de descarga')->assertDontSee('Usuarios y roles');
        $this->get(route('prototype.show', 'cumplimiento'))->assertOk()->assertSee('Filtrar evaluación')
            ->assertDontSee('Configurar criterio ambiental');
        $this->get(route('prototype.show', 'laboratorios'))->assertOk()->assertSee('Adjuntar informe')
            ->assertDontSee('Agregar laboratorio');
    }

    public function test_environmental_data_and_evidence_require_authentication(): void
    {
        $this->getJson(route('environment.data'))->assertUnauthorized();
        $this->get(route('environment.evidence', ['sample', 1]))->assertRedirect(route('login'));
    }

    public function test_environmental_lifecycle_and_access_boundaries_in_postgresql(): void
    {
        if (! filter_var(env('HYDROMAP_PG_TESTS'), FILTER_VALIDATE_BOOL)) {
            $this->markTestSkipped('Configura una base PostgreSQL de pruebas migrada y HYDROMAP_PG_TESTS=true.');
        }

        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->withoutVite();
        Storage::fake('local');
        DB::beginTransaction();

        try {
            [$owner, $facility] = $this->member();
            [$outsider] = $this->member();
            [$operator] = $this->member($facility, 'operator');
            $this->actingAs($owner);
            $this->postOperation('point', [
                'installation' => $facility, 'name' => 'Descarga de prueba', 'destination' => 'Alcantarillado',
                'volume' => '12.5', 'parameters' => ['pH', 'Temperatura', 'Grasas y aceites'],
            ])->assertOk();
            $point = DB::table('discharge_points')->where('facility_id', $facility)->value('id');

            $this->postOperation('sampling', ['point' => $point, 'date' => '2026-12-12'])
                ->assertOk()->assertJsonPath('sampling.0.date', '2026-12-12');

            $measurement = [
                'point' => $point, 'parameter' => 'pH', 'date' => '2026-11-30', 'value' => '8.7',
                'unit' => 'adimensional', 'method' => 'Prueba pH', 'source' => 'Laboratorio ficticio',
            ];
            $this->postOperation('measurement', array_replace($measurement, ['unit' => 'mg/L']))
                ->assertUnprocessable()->assertJsonValidationErrors('unit');
            $this->postOperation('measurement', array_replace($measurement, ['parameter' => 'Turbidez']))
                ->assertUnprocessable()->assertJsonValidationErrors('parameter');
            $this->assertDatabaseMissing('sample_results', ['discharge_point_id' => $point]);
            $this->postOperation('measurement', $measurement)
                ->assertOk()->assertJsonPath('measurements.0.evaluation.label', 'Pendiente de evaluación');
            $this->get(route('prototype.show', ['section' => 'medidores', 'installation' => $facility]))
                ->assertOk()->assertSee('Calidad del agua')->assertSee('pH · adimensional')
                ->assertSee('Temperatura · °C')->assertSee('Grasas y aceites · mg/L')->assertSee('8.70')
                ->assertDontSee('Costo de referencia')->assertDontSee('Turbidez · NTU');

            $criterion = [
                'point' => $point, 'parameter' => 'pH', 'from' => '2026-11-30', 'until' => '2026-11-30',
                'reference' => 'Criterio ficticio', 'version' => 'v1', 'min' => '6', 'max' => '9', 'band' => '0.3',
            ];
            $this->postOperation('criterion', $criterion)->assertOk()
                ->assertJsonPath('measurements.0.evaluation.label', 'Próximo al límite')
                ->assertJsonPath('measurements.0.evaluation.criterion.reference', 'Criterio ficticio · v1');
            $this->postOperation('criterion', array_replace($criterion, ['version' => 'v2']))
                ->assertUnprocessable()->assertJsonValidationErrors('from');
            $this->postOperation('measurement', array_replace($measurement, ['value' => '9.1']))
                ->assertOk()->assertJsonFragment(['label' => 'Fuera del límite']);
            $this->postOperation('measurement', array_replace($measurement, ['value' => '7']))
                ->assertOk()->assertJsonFragment(['label' => 'Dentro del límite']);
            $this->postOperation('criterion', array_replace($criterion, ['parameter' => 'Temperatura', 'exempt' => '1']))
                ->assertOk();
            $this->postOperation('measurement', array_replace($measurement, ['parameter' => 'Temperatura', 'unit' => '°C']))
                ->assertOk()->assertJsonFragment(['label' => 'No aplica']);

            $lab = $this->postOperation('laboratory', [
                'name' => 'Laboratorio ficticio', 'accreditation' => 'FICT-001', 'scope' => 'pH',
                'until' => '2027-06-30',
            ])->assertOk()->json('laboratories.0.id');
            $study = $this->postOperation('study', [
                'point' => $point, 'laboratory' => $lab, 'date' => '2026-12-12', 'analysis' => 'pH',
            ])->assertOk()->json('studies.0.id');
            $file = UploadedFile::fake()->createWithContent('informe.pdf', "%PDF-1.4\n");
            $evidence = $this->post(route('environment.store', 'report'), ['study' => $study, 'report' => $file], ['Accept' => 'application/json'])
                ->assertOk()->json('studies.0.report');
            $this->get($evidence)->assertOk()->assertDownload('evidencia.pdf');

            $this->actingAs($outsider)->getJson(route('environment.data'))->assertOk()->assertJsonCount(0, 'points');
            $this->get($evidence)->assertNotFound();
            $this->postOperation('report', ['study' => $study, 'report' => $file])->assertNotFound();
            $this->postOperation('measurement', $measurement)->assertNotFound();
            $this->actingAs($operator)->getJson(route('environment.data'))->assertOk()->assertJsonCount(0, 'points');
            $this->get($evidence)->assertNotFound();
            $this->postOperation('criterion', $criterion)->assertForbidden();
        } finally {
            DB::rollBack();
        }
    }

    private function postOperation(string $operation, array $data): TestResponse
    {
        return $this->post(route('environment.store', $operation), $data, ['Accept' => 'application/json']);
    }

    private function member(?int $otherFacility = null, string $role = 'admin'): array
    {
        $user = User::factory()->create();
        $organization = $otherFacility
            ? DB::table('facilities')->where('id', $otherFacility)->value('organization_id')
            : DB::table('organizations')->insertGetId(['slug' => (string) Str::uuid(), 'name' => 'Organización ficticia']);
        DB::table('organization_user')->insert([
            'organization_id' => $organization, 'user_id' => $user->id,
            'role' => $role, 'facility_scope' => $otherFacility ? 'assigned' : 'all',
        ]);
        $facility = DB::table('facilities')->insertGetId([
            'organization_id' => $organization, 'code' => (string) Str::uuid(), 'name' => 'Instalación ficticia', 'facility_type' => 'factory',
        ]);
        if ($otherFacility) {
            DB::table('facility_user')->insert(['organization_id' => $organization, 'facility_id' => $facility, 'user_id' => $user->id]);
        }

        return [$user, $facility];
    }
}
