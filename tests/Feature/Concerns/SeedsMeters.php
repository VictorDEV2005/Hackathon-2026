<?php

namespace Tests\Feature\Concerns;

use App\Models\Meter;
use App\Models\MeterReading;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\MeterSeeder;

/**
 * Datos ficticios de MeterSeeder con "ahora" fijo: 30 nov 2026 16:30 en México (22:30 UTC).
 */
trait SeedsMeters
{
    protected const SEEDED_READINGS = 96;

    protected function seedMeters(): void
    {
        $this->withoutVite();
        $this->travelTo('2026-11-30 22:30:00');
        $this->seed(MeterSeeder::class);
    }

    protected function payload(array $overrides = []): array
    {
        return array_merge([
            'meter' => 'MED-001',
            'read_at' => '2026-11-30T16:30', // hora local
            'value' => '4885',
        ], $overrides);
    }

    protected function latestReadingOf(string $code): MeterReading
    {
        return Meter::where('code', $code)->firstOrFail()->readings()->latest('read_at')->firstOrFail();
    }

    /** Persona autenticada de otra organización. */
    protected function otherOrganizationUser(): User
    {
        return User::factory()->create([
            'organization_id' => Organization::create(['name' => 'Otra Empresa'])->id,
        ]);
    }
}
