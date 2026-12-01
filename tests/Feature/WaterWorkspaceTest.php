<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WaterWorkspace;
use Database\Seeders\HidroMapDemoSeeder;
use Database\Seeders\MeterDemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class WaterWorkspaceTest extends TestCase
{
    public function test_workspace_operations_and_downloads_require_login(): void
    {
        $this->postJson(route('water.store', 'facility'))->assertUnauthorized();
        $this->get(route('water.report', 1))->assertRedirect(route('login'));
        $this->get(route('water.evidence', ['reading', 1]))->assertRedirect(route('login'));
        $this->get(route('survey-model.show', 1))->assertRedirect(route('login'));
    }

    public function test_password_recovery_returns_the_same_message_for_any_valid_email(): void
    {
        Password::shouldReceive('sendResetLink')->once()->with(['email' => 'exists@example.test'])->andReturn(Password::RESET_LINK_SENT);
        Password::shouldReceive('sendResetLink')->once()->with(['email' => 'unknown@example.test'])->andReturn(Password::INVALID_USER);
        foreach (['exists@example.test', 'unknown@example.test'] as $email) {
            $this->from(route('password.request'))->post(route('password.email'), ['email' => $email])
                ->assertRedirect(route('password.request'))
                ->assertSessionHas('status', 'Si existe una cuenta para ese correo, recibirás un enlace para restablecer tu contraseña.');
        }
    }

    public function test_water_and_followup_flows_use_postgresql_with_scoped_access(): void
    {
        if (! filter_var(env('HYDROMAP_PG_TESTS'), FILTER_VALIDATE_BOOL)) {
            $this->markTestSkipped('Requiere un esquema PostgreSQL aislado y migrado.');
        }
        $this->assertSame('pgsql', DB::connection()->getDriverName());
        $this->withoutVite();
        DB::beginTransaction();

        try {
            [$admin, $organization] = $this->account('admin');
            [$outsider] = $this->account('admin');
            $this->actingAs($admin);
            $this->post(route('water.store', 'facility'), ['name' => 'Fábrica ficticia', 'type' => 'Fábrica'])->assertRedirect();
            $facility = DB::table('facilities')->where('organization_id', $organization)->value('id');
            $this->post(route('water.store', 'meter'), [
                'facility' => $facility, 'code' => 'TEST-001', 'name' => 'Medidor ficticio', 'unit' => 'm3',
                'type' => 'cumulative', 'method' => 'manual', 'active' => '1',
            ])->assertRedirect();
            $meter = DB::table('meters')->where('facility_id', $facility)->value('id');
            $reading = ['meter' => $meter, 'unit' => 'm3', 'at' => '2025-01-01T10:00', 'value' => '4820'];
            $this->post(route('water.store', 'reading'), $reading)->assertRedirect()->assertSessionHasNoErrors();
            $this->post(route('water.store', 'reading'), array_replace($reading, ['at' => '2025-01-02T10:00', 'value' => '4885']))
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertDatabaseHas('meter_readings', ['meter_id' => $meter, 'consumption_m3' => 65]);
            $this->postJson(route('water.store', 'reading'), array_replace($reading, ['at' => '2025-01-03T10:00', 'value' => '5']))
                ->assertUnprocessable()->assertJsonValidationErrors('value');
            $this->post(route('water.store', 'reading'), array_replace($reading, ['at' => '2025-01-03T10:00', 'value' => '5', 'baseline' => 'reset']))
                ->assertRedirect()->assertSessionHasNoErrors();
            $alert = DB::table('alerts')->where('facility_id', $facility)->where('alert_type', 'meter_baseline')->value('id');
            $this->post(route('water.store', 'alert'), ['id' => $alert, 'status' => 'reviewed', 'responsible' => $admin->id])->assertRedirect();
            $this->assertDatabaseHas('alerts', ['id' => $alert, 'assigned_user_id' => $admin->id, 'status' => 'reviewed']);
            $this->post(route('water.store', 'reading'), array_replace($reading, ['at' => '2025-02-02T10:00', 'value' => '15']))
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->get('/dashboard?facility_id='.$facility.'&period=2025-01&compare_period=2025-02')
                ->assertRedirect(route('prototype.show', ['section' => 'dashboard', 'installation' => $facility, 'month' => '2025-01', 'compare_period' => '2025-02']));
            $this->get(route('prototype.show', ['section' => 'dashboard', 'installation' => $facility, 'month' => '2025-01', 'compare_period' => '2025-02']))
                ->assertOk()->assertSee('Comparar periodos')->assertSee('550.00')->assertSee('10.00');
            $this->get(route('prototype.show', ['section' => 'dashboard', 'compare_period' => '2025-13']))->assertUnprocessable();
            $this->post(route('water.store', 'rate'), ['facility' => $facility, 'from' => '2025-01-01', 'currency' => 'MXN', 'value' => '20'])
                ->assertRedirect();
            $this->post(route('water.store', 'target'), ['facility' => $facility, 'month' => '2025-01', 'value' => '100'])->assertRedirect();

            foreach (WaterWorkspace::SECTIONS as $section) {
                $response = $this->get(route('prototype.show', ['section' => $section, 'month' => '2025-01', 'installation' => $facility]));
                $response->assertOk()->assertSee('Fábrica ficticia');
                if ($section === 'dashboard') {
                    $response->assertSee('1,300.00')->assertSee('65.00');
                }
                if ($section === 'configuracion') {
                    $response->assertSee('Costo calculado')->assertSee('$1,300.00 MXN');
                }
            }
            $this->get(route('prototype.show', ['section' => 'medidores', 'meter' => $meter]))->assertOk()->assertSee('4885');
            foreach (['csv', 'pdf', ...(class_exists(ZipArchive::class) ? ['xlsx'] : [])] as $format) {
                $this->post(route('water.store', ['operation' => 'report', 'month' => '2025-01', 'installation' => $facility]), ['format' => $format])
                    ->assertRedirect()->assertSessionHas('report');
                $report = session('report');
                $this->get(route('water.report', $report))->assertOk()->assertDownload('consumo-2025-01.'.$format);
            }
            $this->post(route('water.store', 'incident'), ['facility' => $facility, 'alert' => $alert, 'title' => 'Incidencia ficticia', 'priority' => 'preventive'])->assertRedirect();
            $incident = DB::table('incidents')->where('facility_id', $facility)->value('id');
            $this->get(route('prototype.show', 'incidencias'))->assertOk()->assertSee('Incidencia ficticia');
            $event = ['incident' => $incident, 'description' => 'Se revisó la situación.'];
            $this->postJson(route('water.store', 'event'), $event + ['status' => 'closed'])->assertUnprocessable();
            foreach (['in_progress', 'resolved', 'closed'] as $status) {
                $this->post(route('water.store', 'event'), $event + ['status' => $status])->assertRedirect();
            }
            $this->assertDatabaseHas('incidents', ['id' => $incident, 'status' => 'closed']);
            $this->assertSame(4, DB::table('incident_events')->where('incident_id', $incident)->count());
            $this->actingAs($outsider)->get(route('water.report', $report))->assertNotFound();
            $this->get(route('prototype.show', ['section' => 'medidores', 'meter' => $meter]))->assertNotFound();
            $this->postJson(route('water.store', 'reading'), $reading)->assertNotFound();
        } finally {
            DB::rollBack();
        }
    }

    public function test_registered_reading_page_history_filter_and_demo_meters(): void
    {
        if (! filter_var(env('HYDROMAP_PG_TESTS'), FILTER_VALIDATE_BOOL)) {
            $this->markTestSkipped('Requiere un esquema PostgreSQL aislado y migrado.');
        }
        $this->withoutVite();
        DB::beginTransaction();

        try {
            $this->seed(MeterDemoSeeder::class);
            $this->seed(MeterDemoSeeder::class);
            $organization = DB::table('organizations')->where('slug', 'demo-horizonte')->value('id');
            $this->assertSame(3, DB::table('meters')->where('organization_id', $organization)->whereIn('code', ['MED-001', 'MED-021', 'MED-034'])
                ->whereIn('facility_id', DB::table('facilities')->where('organization_id', $organization)->whereIn('code', ['NORTE', 'BAJIO', 'LOGISTICO'])->select('id'))->count());
            $meter = DB::table('meters')->join('facilities', 'facilities.id', '=', 'meters.facility_id')
                ->where('meters.organization_id', $organization)->where('facilities.code', 'NORTE')->where('meters.code', 'MED-001')->value('meters.id');
            $this->assertSame(4820.0, (float) DB::table('meter_readings')->where('meter_id', $meter)->where('read_at', '>=', '2026-11-01')->sum('consumption_m3'));

            $admin = User::where('email', 'admin@hidromap-demo.example')->firstOrFail();
            $this->actingAs($admin);
            $response = $this->post(route('water.store', 'reading'), [
                'meter' => $meter, 'unit' => 'm3', 'at' => '2026-11-30T12:00', 'value' => '4.866,5', 'notes' => 'Lectura de prueba',
            ]);
            $id = DB::table('meter_readings')->where('meter_id', $meter)->orderByDesc('read_at')->value('id');
            $response->assertRedirect(route('water.reading', ['id' => $id]))->assertSessionHas('status', 'Lectura registrada.');
            $this->get(route('water.reading', ['id' => $id]))->assertOk()->assertSee('Lectura registrada')->assertSee('4866.500000')->assertSee('Lectura de prueba');

            $this->get(route('prototype.show', ['section' => 'medidores', 'meter' => $meter, 'from' => '2026-11-10', 'to' => '2026-11-12']))
                ->assertOk()->assertSee('10/11/2026')->assertSee('12/11/2026')->assertDontSee('13/11/2026')->assertDontSee('09/11/2026');
            $this->get(route('prototype.show', ['section' => 'medidores', 'meter' => $meter, 'from' => '2026-11-12', 'to' => '2026-11-10']))->assertUnprocessable();
            $this->get(route('prototype.show', ['section' => 'medidores', 'meter' => $meter, 'from' => 'ayer']))->assertUnprocessable();

            [$outsider] = $this->account('admin');
            $this->actingAs($outsider)->get(route('water.reading', ['id' => $id]))->assertNotFound();
        } finally {
            DB::rollBack();
        }
    }

    public function test_login_derives_the_company_and_only_accepts_an_active_membership(): void
    {
        if (! filter_var(env('HYDROMAP_PG_TESTS'), FILTER_VALIDATE_BOOL)) {
            $this->markTestSkipped('Requiere un esquema PostgreSQL aislado y migrado.');
        }
        $this->withoutVite();
        DB::beginTransaction();

        try {
            [$user, $first] = $this->account('admin');
            [, $second] = $this->account('admin');
            [, $inactive] = $this->account('admin');
            $credentials = ['email' => $user->email, 'password' => 'password'];
            $this->post(route('environment.login'), $credentials)->assertRedirect(route('prototype.show', 'dashboard'))
                ->assertSessionHas('environment_organization', $first);
            $this->post(route('environment.logout'))->assertRedirect(route('login'));

            foreach ([$second => true, $inactive => false] as $company => $active) {
                DB::table('organization_user')->insert([
                    'organization_id' => $company, 'user_id' => $user->id, 'role' => 'operator', 'is_active' => $active,
                ]);
            }

            $this->post(route('environment.login'), $credentials)->assertRedirect(route('login.company'));
            $this->assertGuest();
            $this->get(route('login.company'))->assertOk()->assertSee('value="'.$second.'"', false)
                ->assertDontSee('value="'.$inactive.'"', false);
            $this->from(route('login.company'))->post(route('login.company.store'), ['company' => $inactive])
                ->assertSessionHasErrors('company');
            $this->post(route('login.company.store'), ['company' => $second])
                ->assertRedirect(route('prototype.show', 'dashboard'))->assertSessionHas('environment_organization', $second);
            $this->assertAuthenticatedAs($user);
        } finally {
            DB::rollBack();
        }
    }

    public function test_active_membership_allows_3d_without_granting_administrative_permissions(): void
    {
        if (! filter_var(env('HYDROMAP_PG_TESTS'), FILTER_VALIDATE_BOOL)) {
            $this->markTestSkipped('Requiere un esquema PostgreSQL aislado y migrado.');
        }
        $this->withoutVite();
        Storage::fake('local');
        DB::beginTransaction();

        try {
            $this->seed(HidroMapDemoSeeder::class);
            $claragua = User::where('email', 'claragua@hidromap-demo.example')->firstOrFail();
            $horizonte = User::where('email', 'admin@hidromap-demo.example')->firstOrFail();
            $operator = User::where('email', 'operador@hidromap-demo.example')->firstOrFail();
            $organization = DB::table('organizations')->where('slug', 'demo-horizonte')->value('id');

            $this->actingAs($claragua)->get(route('prototype.show', 'hydromap-3d'))->assertOk()->assertSee('Sin modelos registrados');
            $this->get(route('environment.data'))->assertOk();
            $this->get(route('prototype.show', 'usuarios'))->assertOk()->assertSee('Invitar usuario')
                ->assertSee('aria-label="HidroMap 3D"', false);
            $this->get(route('prototype.show', 'configuracion'))->assertOk()->assertSee('Membresía de la empresa')->assertSee('Registrar tarifa');

            $this->actingAs($horizonte)->get(route('prototype.show', 'hydromap-3d'))->assertOk()->assertSee('Sin modelos registrados')
                ->assertSee('aria-label="HidroMap 3D"', false);
            $this->actingAs($operator)->get(route('prototype.show', 'hydromap-3d'))->assertOk()->assertSee('Sin modelos registrados');
            $this->get(route('prototype.show', 'usuarios'))->assertForbidden();
            $this->get(route('prototype.show', 'configuracion'))->assertForbidden();
            $this->postJson(route('water.store', 'organization'), ['name' => 'Nombre ficticio', 'timezone' => 'UTC'])->assertForbidden();

            $north = DB::table('facilities')->where('organization_id', $organization)->where('code', 'NORTE')->value('id');
            $otherSite = DB::table('facilities')->where('organization_id', $organization)->where('code', 'BAJIO')->value('id');
            $file = tempnam(sys_get_temp_dir(), 'survey-');
            $json = str_pad('{"asset":{"version":"2.0"},"meshes":[{"primitives":[]}]}', 56);
            file_put_contents($file, 'glTF'.pack('V3', 2, 20 + strlen($json), strlen($json)).'JSON'.$json);
            try {
                $this->artisan('hidromap:import-model', ['file' => $file, 'organization' => 'demo-horizonte', 'facility' => 'NORTE'])->assertSuccessful();
            } finally {
                unlink($file);
            }
            $this->get(route('prototype.show', 'hydromap-3d'))->assertOk()->assertSee('<model-viewer', false);
            $this->get(route('survey-model.show', $north))->assertOk()->assertHeader('Content-Type', 'model/gltf-binary');
            $this->get(route('survey-model.show', $otherSite))->assertNotFound();
            $this->actingAs($claragua)->get(route('survey-model.show', $north))->assertNotFound();
            $this->actingAs($operator);
            DB::table('organization_user')->where('organization_id', $organization)->where('user_id', $operator->id)->update(['is_active' => false]);
            $this->get(route('prototype.show', 'hydromap-3d'))->assertForbidden();
            $this->get(route('survey-model.show', $north))->assertForbidden();
        } finally {
            DB::rollBack();
        }
    }

    private function account(string $role): array
    {
        $user = User::factory()->create();
        $organization = DB::table('organizations')->insertGetId(['name' => 'Empresa ficticia', 'slug' => (string) Str::uuid()]);
        DB::table('organization_user')->insert(['organization_id' => $organization, 'user_id' => $user->id, 'role' => $role, 'facility_scope' => 'all']);

        return [$user, $organization];
    }
}
