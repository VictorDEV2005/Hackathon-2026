<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE meters ADD COLUMN meter_type varchar(16) NOT NULL DEFAULT 'cumulative'
                CHECK (meter_type IN ('cumulative', 'interval'));
            ALTER TABLE meter_readings ADD COLUMN baseline_reason varchar(16)
                CHECK (baseline_reason IN ('initial', 'reset', 'replacement'));
            ALTER TABLE alerts ADD COLUMN rule_key varchar(180);
            CREATE UNIQUE INDEX alerts_rule_key ON alerts (organization_id, rule_key);
            ALTER TABLE reports ADD COLUMN snapshot jsonb;
            SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            ALTER TABLE reports DROP COLUMN snapshot;
            DROP INDEX alerts_rule_key;
            ALTER TABLE alerts DROP COLUMN rule_key;
            ALTER TABLE meter_readings DROP COLUMN baseline_reason;
            ALTER TABLE meters DROP COLUMN meter_type;
            SQL);
    }
};
