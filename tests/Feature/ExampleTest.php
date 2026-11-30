<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')->assertRedirect(route('reservoirs.index'));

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
}
