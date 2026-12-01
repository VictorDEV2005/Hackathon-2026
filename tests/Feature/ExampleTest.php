<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();

        $this->get('/')->assertRedirect(route('prototype.show', 'dashboard'));

        $this->get('/presas')
            ->assertOk()
            ->assertSee('Presa Valle del Roble')
            ->assertSee(route('reservoirs.show', 'valle-del-roble'));

        $this->get('/presas/valle-del-roble')
            ->assertOk()
            ->assertSee('248 ha')
            ->assertSee('Observación');

        $this->get('/presas/desconocida')->assertNotFound();
    }

    public function test_navigation_shell_and_demonstration_pages_are_available(): void
    {
        $this->withoutVite();

        $this->get('/prototipo/dashboard')
            ->assertOk()
            ->assertSee('Distribución por instalación')
            ->assertSee('Toda la empresa')
            ->assertSee('Periodo histórico')
            ->assertSee('Centro de notificaciones')
            ->assertSee('AquaCorp México');

        foreach ([
            '/prototipo/instalaciones' => 'Planta Querétaro',
            '/prototipo/consumo' => 'Comportamiento del consumo',
            '/prototipo/medidores' => 'Medidores inteligentes',
            '/prototipo/aguas-residuales' => 'Descarga norte',
            '/prototipo/cumplimiento' => 'Dentro de límite',
            '/prototipo/laboratorios' => 'Laboratorio AquaLab',
            '/prototipo/alertas' => 'Consumo inusual',
            '/prototipo/incidencias' => 'En progreso',
            '/prototipo/reportes' => 'Consumo hídrico mensual',
            '/prototipo/hydromap-3d' => 'Servicio no habilitado',
            '/prototipo/usuarios' => 'Ana Ruiz',
            '/prototipo/configuracion' => 'AquaCorp México',
        ] as $uri => $expectedContent) {
            $this->get($uri)->assertOk()->assertSee($expectedContent);
        }

        $this->get('/prototipo/instalaciones')
            ->assertOk()
            ->assertDontSee('Periodo histórico')
            ->assertSee('Instalación autorizada');

        $this->get('/prototipo/no-existe')->assertNotFound();
    }
}
