<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\SeedsMeters;
use Tests\TestCase;

class MeterHistoryTest extends TestCase
{
    use RefreshDatabase, SeedsMeters;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedMeters();
    }

    public function test_the_history_is_paginated_from_newest_to_oldest(): void
    {
        $this->get('/prototipo/medidores/historial')
            ->assertOk()
            ->assertSee('Historial de lecturas')
            ->assertSee('96 lecturas')
            ->assertSee('Página 1 de 7')
            ->assertSee('Siguiente');

        $this->get('/prototipo/medidores/historial?page=7')->assertOk()->assertSee('Página 7 de 7')->assertSee('Línea base');
    }

    public function test_the_history_can_be_filtered_by_meter(): void
    {
        $this->get('/prototipo/medidores/historial?meter=MED-034')
            ->assertOk()
            ->assertSee('26 lecturas') // 5 de octubre + línea base y 20 de noviembre
            ->assertSee('MED-034')
            ->assertDontSee('Planta Bajío');
    }

    public function test_the_history_can_be_filtered_by_local_dates(): void
    {
        // Solo el 1 de octubre en hora local: las 3 líneas base de las 00:00.
        $this->get('/prototipo/medidores/historial?from=2026-10-01&to=2026-10-01')
            ->assertOk()
            ->assertSee('3 lecturas');

        $this->get('/prototipo/medidores/historial?meter=MED-001&from=2026-11-30&to=2026-11-30')
            ->assertOk()
            ->assertSee('1 lectura')
            ->assertSee('4.820 m³');

        $this->get('/prototipo/medidores/historial?from=2027-01-01')->assertOk()->assertSee('No hay lecturas con estos filtros.');
    }

    public function test_invalid_filters_show_spanish_messages(): void
    {
        $this->get('/prototipo/medidores/historial?from=2026-11-10&to=2026-11-01')
            ->assertRedirect()
            ->assertSessionHasErrors(['to' => 'La fecha final no puede ser anterior a la inicial.']);

        $this->get('/prototipo/medidores/historial?from=ayer')
            ->assertSessionHasErrors(['from' => 'La fecha inicial no es válida.']);
    }

    public function test_the_detail_and_the_inventory_link_to_the_full_history(): void
    {
        $this->get('/prototipo/medidores')->assertSee(route('meters.history'), false);
        $this->get('/prototipo/medidores/MED-001')->assertSee(route('meters.history', ['meter' => 'MED-001']), false);
    }
}
