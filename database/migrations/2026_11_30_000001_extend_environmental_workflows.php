<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE discharge_points
                ADD COLUMN parameters jsonb NOT NULL DEFAULT '[]',
                ADD COLUMN reported_volume_m3 numeric(18,6) CHECK (reported_volume_m3 >= 0);
            ALTER TABLE laboratories
                ADD COLUMN accreditation_until date,
                ADD COLUMN certificate_path text;
            ALTER TABLE discharge_samples
                ADD COLUMN analysis_requested varchar(150),
                ADD COLUMN source_name varchar(150);
            ALTER TABLE evaluation_criteria
                DROP CONSTRAINT evaluation_criteria_check,
                DROP CONSTRAINT evaluation_criteria_check2,
                ADD COLUMN not_applicable boolean NOT NULL DEFAULT false,
                ADD COLUMN proximity_band numeric(18,6) NOT NULL DEFAULT 0 CHECK (proximity_band >= 0),
                ADD CONSTRAINT evaluation_criteria_limits CHECK (not_applicable OR lower_limit IS NOT NULL OR upper_limit IS NOT NULL),
                ADD CONSTRAINT evaluation_criteria_dates CHECK (effective_to IS NULL OR effective_to >= effective_from);
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE evaluation_criteria
                DROP CONSTRAINT evaluation_criteria_limits,
                DROP CONSTRAINT evaluation_criteria_dates,
                ADD CONSTRAINT evaluation_criteria_check CHECK (lower_limit IS NOT NULL OR upper_limit IS NOT NULL),
                ADD CONSTRAINT evaluation_criteria_check2 CHECK (effective_to IS NULL OR effective_to > effective_from),
                DROP COLUMN not_applicable,
                DROP COLUMN proximity_band;
            ALTER TABLE discharge_samples DROP COLUMN analysis_requested, DROP COLUMN source_name;
            ALTER TABLE laboratories DROP COLUMN accreditation_until, DROP COLUMN certificate_path;
            ALTER TABLE discharge_points DROP COLUMN parameters, DROP COLUMN reported_volume_m3;
            SQL);
    }
};
