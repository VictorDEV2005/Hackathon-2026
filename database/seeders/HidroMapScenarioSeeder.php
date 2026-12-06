<?php

namespace Database\Seeders;

use App\Models\User;
use App\Policies\EnvironmentalPolicy;
use App\Services\EnvironmentalWorkspace;
use App\Services\WaterReports;
use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HidroMapScenarioSeeder extends Seeder
{
    public function run(): void
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql') {
            throw new RuntimeException('El escenario de HidroMap requiere PostgreSQL.');
        }

        $db->transaction(function () use ($db): void {
            foreach ([
                'demo-horizonte' => ['admin@hidromap-demo.example', 'NORTE'],
                'demo-claragua' => ['claragua@hidromap-demo.example', 'CENTRO'],
            ] as $slug => [$email, $site]) {
                $organization = $db->table('organizations')->where('slug', $slug)->lockForUpdate()->first();
                $user = User::where('email', $email)->first();
                if (! $organization || ! $user) {
                    throw new RuntimeException('Primero ejecuta HidroMapDemoSeeder para crear las cuentas y las empresas ficticias.');
                }

                $policy = app(EnvironmentalPolicy::class);
                $membership = $policy->membership($user, $organization->id);
                if ($membership->role !== 'admin') {
                    throw new RuntimeException('La cuenta ficticia debe conservar su rol de administración.');
                }
                $facilities = $policy->facilities($user, $membership)->get()->keyBy('id');
                $facility = $facilities->firstWhere('code', $site);
                if (! $facility) {
                    throw new RuntimeException('Falta la instalación ficticia '.$site.'.');
                }

                $this->environment($db, $organization->id, $facility->id, $user->id);
                $start = CarbonImmutable::parse('2026-11-01', $organization->timezone);
                foreach (['water_summary', 'environment_summary'] as $type) {
                    $key = [
                        'organization_id' => $organization->id, 'facility_id' => $facility->id, 'requested_by' => $user->id,
                        'report_type' => $type, 'format' => 'csv', 'period_start' => $start->toDateString(),
                        'period_end' => $start->addMonth()->toDateString(),
                    ];
                    if (! $db->table('reports')->where($key)->whereNotNull('snapshot')->exists()) {
                        app(WaterReports::class)->create([
                            'organization' => $organization, 'user' => $user, 'membership' => $membership,
                            'facility' => $facility->id, 'facilities' => $facilities, 'start' => $start,
                            'comparisonStart' => $start->subMonth(), 'reportType' => $type,
                        ], 'csv');
                    }
                }
            }
        });
    }

    private function environment(Connection $db, int $organization, int $facility, int $admin): void
    {
        $site = ['organization_id' => $organization, 'facility_id' => $facility];
        $parameters = array_keys(EnvironmentalWorkspace::UNITS);
        $point = $this->existingId($db, 'discharge_points', $site + ['code' => 'DEMO-D01'], [
            'name' => 'Descarga de tratamiento · Demo', 'destination' => 'Alcantarillado municipal ficticio',
            'parameters' => json_encode($parameters, JSON_THROW_ON_ERROR), 'reported_volume_m3' => 18,
        ]);
        $db->table('discharge_points')->where($site)->where('id', $point)->where('name', 'Descarga de tratamiento · Demo')
            ->update(['parameters' => json_encode($parameters, JSON_THROW_ON_ERROR)]);
        $lab = $this->existingId($db, 'laboratories', ['organization_id' => $organization, 'accreditation_reference' => 'DEMO-LAB-001'], [
            'name' => 'Laboratorio de demostración', 'accreditation_scope' => 'Análisis ilustrativos de agua residual',
            'accreditation_until' => '2027-06-30',
        ]);
        $scope = $site + ['discharge_point_id' => $point];
        $sample = $this->existingId($db, 'discharge_samples', $scope + [
            'sampled_at' => '2026-11-29 16:00:00+00', 'source_name' => 'Escenario ficticio HidroMap',
        ], ['laboratory_id' => $lab, 'reported_volume_m3' => 18]);
        $schedule = $scope + ['laboratory_id' => $lab, 'scheduled_at' => '2026-12-12 16:00:00+00'];
        $subject = 'Demo · Seguimiento de calidad del agua';
        if (! $db->table('discharge_samples')->where($schedule)->whereIn('analysis_requested', [
            $subject, 'Demo · Seguimiento de pH, DQO y SST',
        ])->exists()) {
            $db->table('discharge_samples')->insert($schedule + ['analysis_requested' => $subject]);
        }

        foreach ([
            ['pH', 7.2, 6, 9, 0.3, 'within_limit'],
            ['Grasas y aceites', 62, null, 50, 5, 'outside_limit'],
            ['Temperatura', 24, null, null, 0, 'not_applicable'],
        ] as [$parameter, $value, $lower, $upper, $band, $status]) {
            $parameterKey = ['parameter_code' => $parameter, 'unit' => EnvironmentalWorkspace::UNITS[$parameter]];
            $criteria = $db->table('evaluation_criteria')->where($scope + $parameterKey)
                ->where('effective_from', '<=', '2026-12-31')
                ->where(fn ($query) => $query->whereNull('effective_to')->orWhere('effective_to', '>=', '2026-11-01'));
            if ($criteria->where('version', '<>', 'demo-v1')->exists()) {
                continue;
            }
            $criterion = $this->existingId($db, 'evaluation_criteria', $scope + $parameterKey + ['version' => 'demo-v1'], [
                'reference' => 'Límite ficticio de demostración', 'effective_from' => '2026-11-01', 'effective_to' => '2026-12-31',
                'lower_limit' => $lower, 'upper_limit' => $upper, 'proximity_band' => $band,
                'not_applicable' => $status === 'not_applicable', 'is_illustrative' => true,
            ]);
            $result = $this->existingId($db, 'sample_results', $scope + $parameterKey + ['sample_id' => $sample], [
                'criterion_id' => $criterion, 'measured_value' => $value,
                'analysis_method' => 'Método ficticio para demostración', 'evaluation_status' => $status,
            ]);
            if ($db->table('sample_results')->where('id', $result)->where('evaluation_status', 'outside_limit')->exists()) {
                $this->incident($db, $scope, $admin, $result);
            }
        }
    }

    private function incident(Connection $db, array $scope, int $admin, int $result): void
    {
        $alert = $this->existingId($db, 'alerts', [
            'organization_id' => $scope['organization_id'], 'rule_key' => 'result:'.$result,
        ], $scope + [
            'alert_type' => 'environmental_limit', 'title' => 'Demo · Grasas y aceites fuera del límite ilustrativo',
            'priority' => 'high', 'status' => 'reviewed', 'assigned_user_id' => $admin,
            'detected_at' => '2026-11-29 17:00:00+00',
        ]);
        $incident = $this->existingId($db, 'incidents', [
            'organization_id' => $scope['organization_id'], 'facility_id' => $scope['facility_id'], 'alert_id' => $alert,
        ], [
            'title' => 'Demo · Revisar grasas y aceites de la descarga', 'priority' => 'high',
            'status' => 'investigating', 'assigned_user_id' => $admin,
            'description' => 'Caso ficticio para probar el flujo de seguimiento.',
            'due_at' => '2026-12-12 23:59:59+00',
        ]);
        $this->existingId($db, 'incident_events', [
            'organization_id' => $scope['organization_id'], 'incident_id' => $incident,
            'event_type' => 'demo_review',
        ], ['actor_user_id' => $admin, 'description' => 'Demo · Se asignó la revisión del proceso y se programó un nuevo muestreo.']);
    }

    private function existingId(Connection $db, string $table, array $key, array $values = []): int
    {
        return (int) ($db->table($table)->where($key)->value('id') ?? $db->table($table)->insertGetId($key + $values));
    }
}
