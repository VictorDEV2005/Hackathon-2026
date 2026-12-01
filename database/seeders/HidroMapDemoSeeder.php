<?php

namespace Database\Seeders;

use Illuminate\Database\Connection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class HidroMapDemoSeeder extends Seeder
{
    private const START = '2026-11-01 00:00:00+00';

    public function run(): void
    {
        $db = DB::connection('pgsql');

        $db->transaction(function () use ($db): void {
            if (! $db->getSchemaBuilder()->hasTable('organizations')) {
                throw new RuntimeException('Aplica primero las migraciones en el esquema de HidroMap.');
            }

            $basic = $this->price($db, 'demo-hidrico', 'Básico', 990, false);
            $advanced = $this->price($db, 'demo-ambiental', 'Plan 2 · HidroMap 3D', 1490, true);

            $north = $this->organization($db, 'demo-horizonte', 'Demo · Grupo Horizonte', $advanced, 1490);
            $south = $this->organization($db, 'demo-claragua', 'Demo · Claragua', $basic, 990);

            $admin = $this->member($db, $north, 'admin@hidromap-demo.example', 'Laura Méndez', 'admin', 'all');
            $operator = $this->member($db, $north, 'operador@hidromap-demo.example', 'Omar Ruiz', 'operator', 'assigned');
            $adminSouth = $this->member($db, $south, 'claragua@hidromap-demo.example', 'Ana Ríos', 'admin', 'all');

            $facility = $this->meterDemo($db, $north, $operator, 'NORTE', 'Planta Norte', 'Querétaro', [4820, 4885, 4945]);
            $db->table('facility_user')->insertOrIgnore(['organization_id' => $north, 'facility_id' => $facility, 'user_id' => $operator]);
            $this->meterDemo($db, $north, $admin, 'BAJIO', 'Planta Bajío', 'Guanajuato', [3100, 3152, 3205]);
            $this->meterDemo($db, $south, $adminSouth, 'CENTRO', 'Centro Claragua', 'Hidalgo', [950, 970, 994]);
        });
    }

    private function price(Connection $db, string $code, string $name, int $amount, bool $includes3d): int
    {
        $db->table('plans')->updateOrInsert(['code' => $code], [
            'name' => $name, 'includes_environmental' => true, 'includes_3d' => $includes3d, 'is_active' => true,
        ]);
        $plan = $db->table('plans')->where('code', $code)->value('id');
        $key = ['plan_id' => $plan, 'currency' => 'MXN', 'billing_interval' => 'month', 'effective_from' => self::START];
        $db->table('plan_prices')->insertOrIgnore($key + ['amount' => $amount, 'is_listed' => false]);

        return (int) $db->table('plan_prices')->where($key)->value('id');
    }

    private function organization(Connection $db, string $slug, string $name, int $price, int $amount): int
    {
        $db->table('organizations')->insertOrIgnore(['slug' => $slug, 'name' => $name]);
        $organization = (int) $db->table('organizations')->where('slug', $slug)->lockForUpdate()->value('id');
        $subscriptions = $db->table('subscriptions')->where('organization_id', $organization);
        $existing = (clone $subscriptions)->whereNull('ended_at')->first();

        if ($existing && (int) $existing->plan_price_id !== $price) {
            throw new RuntimeException("La empresa {$slug} ya tiene otra suscripción vigente.");
        }

        $periodStart = Carbon::now('UTC');
        $periodEnd = $periodStart->copy()->addMonthNoOverflow();
        if (! $existing) {
            $subscriptions->insert([
                'organization_id' => $organization, 'plan_price_id' => $price, 'agreed_amount' => $amount,
                'currency' => 'MXN', 'billing_interval' => 'month', 'status' => 'active', 'started_at' => $periodStart->toIso8601String(),
                'current_period_start' => $periodStart->toIso8601String(), 'current_period_end' => $periodEnd->toIso8601String(),
            ]);
        } elseif ($existing->status === 'active' && $periodStart->greaterThanOrEqualTo(Carbon::parse($existing->current_period_end))) {
            $subscriptions->where('id', $existing->id)->update([
                'current_period_start' => $periodStart->toIso8601String(), 'current_period_end' => $periodEnd->toIso8601String(),
            ]);
        }

        return $organization;
    }

    private function member(Connection $db, int $organization, string $email, string $name, string $role, string $scope): int
    {
        $user = $db->table('users')->where('email', $email)->value('id');

        if ($user === null) {
            $db->table('users')->insertOrIgnore([
                'email' => $email, 'name' => $name, 'password' => Hash::make(Str::random(40)),
            ]);
            $user = $db->table('users')->where('email', $email)->value('id');
        }

        $db->table('organization_user')->insertOrIgnore([
            'organization_id' => $organization, 'user_id' => $user, 'role' => $role, 'facility_scope' => $scope,
        ]);

        return (int) $user;
    }

    private function meterDemo(Connection $db, int $organization, int $user, string $code, string $name, string $location, array $readings): int
    {
        $facilityKey = ['organization_id' => $organization, 'code' => $code];
        $db->table('facilities')->insertOrIgnore($facilityKey + [
            'name' => $name, 'facility_type' => 'factory', 'location' => $location, 'responsible_user_id' => $user,
        ]);
        $facility = (int) $db->table('facilities')->where($facilityKey)->value('id');
        $scope = ['organization_id' => $organization, 'facility_id' => $facility];
        $areaKey = $scope + ['name' => 'Producción'];
        $db->table('facility_areas')->insertOrIgnore($areaKey);
        $area = $db->table('facility_areas')->where($areaKey)->value('id');
        $meterKey = $scope + ['code' => 'MED-001'];
        $db->table('meters')->insertOrIgnore($meterKey + ['name' => 'Entrada principal', 'unit' => 'm3', 'area_id' => $area]);
        $meter = $db->table('meters')->where($meterKey)->value('id');

        foreach ($readings as $index => $reading) {
            $day = [1, 15, 29][$index];
            $db->table('meter_readings')->insertOrIgnore($scope + [
                'meter_id' => $meter, 'recorded_by' => $user, 'read_at' => sprintf('2026-11-%02d 12:00:00+00', $day),
                'reading_value' => $reading, 'is_baseline' => $index === 0,
                'consumption_m3' => $index === 0 ? null : $reading - $readings[$index - 1],
            ]);
        }

        $db->table('consumption_targets')->insertOrIgnore($scope + ['month_start' => '2026-11-01', 'target_m3' => 150]);
        $db->table('water_rates')->insertOrIgnore($scope + ['effective_from' => '2026-11-01', 'currency' => 'MXN', 'amount_per_m3' => 20]);

        return $facility;
    }
}
