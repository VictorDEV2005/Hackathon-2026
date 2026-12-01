<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_configuration_shows_rates_costs_and_missing_rate(): void
    {
        $this->withoutVite();

        $this->get('/prototipo/configuracion')
            ->assertOk()
            ->assertSee('Preferencias empresariales')
            ->assertSee('AquaCorp México')   // lo exige ExampleTest
            ->assertSee('$1,300.00 MXN', false)  // 65 m³ × 20 MXN/m³
            ->assertSee('No disponible');        // sin tarifa aplicable
    }
}