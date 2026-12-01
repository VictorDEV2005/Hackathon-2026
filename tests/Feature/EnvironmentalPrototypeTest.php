<?php

namespace Tests\Feature;

use Tests\TestCase;

class EnvironmentalPrototypeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_wastewater_page_shows_points_and_measurement_form(): void
    {
        $this->get('/prototipo/aguas-residuales')
            ->assertOk()
            ->assertSee('Puntos de descarga')
            ->assertSee('Registrar punto de descarga')
            ->assertSee('Registrar medición')
            ->assertSee('Responsable del muestreo')
            ->assertSee(route('environmental.measurements.store'), false);
    }

    public function test_compliance_page_lists_every_evaluation_state(): void
    {
        $response = $this->get('/prototipo/cumplimiento')->assertOk();

        foreach (['Dentro del límite', 'Próximo al límite', 'Fuera del límite', 'Pendiente de evaluación', 'No aplica'] as $state) {
            $response->assertSee($state);
        }

        $response
            ->assertSee('Matriz de evaluación')
            ->assertSee('Criterios configurados')
            ->assertSee(route('environmental.criteria.store'), false);
    }

    public function test_laboratories_page_shows_directory_and_requests(): void
    {
        $this->get('/prototipo/laboratorios')
            ->assertOk()
            ->assertSee('Directorio de laboratorios')
            ->assertSee('Estudios y resultados')
            ->assertSee('Solicitar muestreo')
            ->assertSee('Adjuntar informe de laboratorio')
            ->assertSee('Propuesta visual');
    }

    public function test_measurement_requires_valid_data(): void
    {
        $this->post(route('environmental.measurements.store'), [])
            ->assertSessionHasErrors(['discharge_point_id', 'sampled_at', 'parameter_code', 'measured_value', 'unit']);
    }
}
