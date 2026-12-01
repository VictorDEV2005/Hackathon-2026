<?php

namespace Tests\Feature;

use App\Actions\RecordMeterReading;
use App\Models\Meter;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\SeedsMeters;
use Tests\TestCase;

/**
 * Restricciones y bloqueo propios de PostgreSQL. Se omite con SQLite (valor por defecto de phpunit.xml).
 *
 * Ejecútalo contra una base de pruebas SEPARADA (RefreshDatabase reconstruye el esquema):
 *   $env:DB_CONNECTION="pgsql"; $env:DB_DATABASE="hydromap_test"; php artisan test --filter=PostgresMeterConstraintsTest
 */
class PostgresMeterConstraintsTest extends TestCase
{
    use RefreshDatabase, SeedsMeters;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requiere PostgreSQL (DB_CONNECTION=pgsql con una base de pruebas).');
        }

        $this->seedMeters();
    }

    public function test_the_database_rejects_two_readings_of_the_same_meter_at_the_same_instant(): void
    {
        $meter = Meter::where('code', 'MED-001')->firstOrFail();
        $last = $meter->readings()->latest('read_at')->firstOrFail();

        $this->expectException(QueryException::class);

        $meter->readings()->create([
            'read_at' => $last->read_at, 'value' => 9999, 'unit' => 'm3', 'source' => 'manual',
        ]);
    }

    public function test_recording_a_reading_locks_the_meter_row(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = strtolower($query->sql);
        });

        app(RecordMeterReading::class)->handle(
            Meter::where('code', 'MED-001')->firstOrFail(),
            CarbonImmutable::parse('2026-11-30 22:30:00', 'UTC'),
            '4885',
        );

        $this->assertNotEmpty(array_filter($queries, fn ($sql) => str_contains($sql, 'for update')));
    }

    public function test_readings_are_deleted_with_their_meter(): void
    {
        // Las lecturas se eliminan en cascada con su medidor, nunca quedan huérfanas.
        $meter = Meter::where('code', 'MED-034')->firstOrFail();
        $id = $meter->id;
        $meter->delete();

        $this->assertDatabaseMissing('meter_readings', ['meter_id' => $id]);
    }
}
