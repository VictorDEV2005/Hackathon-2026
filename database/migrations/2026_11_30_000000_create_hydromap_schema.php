<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

return new class extends Migration
{
    public function up(): void
    {
        $this->requirePostgreSql();

        DB::unprepared(File::get(database_path('schema/hydromap-pgsql.sql')));
    }

    public function down(): void
    {
        $this->requirePostgreSql();

        DB::unprepared(<<<'SQL'
            DROP TABLE survey_assets, surveys, reports, incident_events, incidents,
                alerts, sample_results, evaluation_criteria, discharge_samples,
                laboratories, discharge_points, water_rates, consumption_targets,
                meter_readings, meters, facility_areas, facility_user, facilities,
                organization_user, subscription_invoices, subscriptions,
                plan_prices, plans, organizations;
            SQL);
    }

    private function requirePostgreSql(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('HydroMap requiere PostgreSQL para aplicar su esquema.');
        }
    }
};
