<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->withoutVite();

        $this->actingAs(User::factory()->make());
        $this->get('/')->assertOk()->assertSee('Ingresar al sistema');
        $this->get(route('login'))->assertRedirect(route('prototype.show', 'dashboard'));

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

    public function test_guests_see_the_public_page_first_and_cannot_open_internal_pages(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertSee('Ingresar al sistema')
            ->assertSee('href="'.route('login', [], false).'"', false)
            ->assertDontSee('Navegación principal');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Iniciar sesión')
            ->assertSee('Recuperar contraseña')
            ->assertDontSee('Identificador de organización')
            ->assertDontSee('Navegación principal');

        foreach (['/prototipo/dashboard', '/dashboard', '/lecturas/registrar', '/prototipo/medidores', '/prototipo/medidores/1', '/prototipo/laboratorios', '/presas', '/presas/valle-del-roble'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }

        $this->get(route('password.request'))->assertOk()->assertSee('Recuperar contraseña');
        $this->get(route('login.company'))->assertRedirect(route('login'));
        $this->post(route('login.company.store'), ['company' => 1])->assertRedirect(route('login'));
    }

    public function test_unknown_prototype_section_returns_not_found(): void
    {
        $this->withoutVite();
        $this->actingAs(User::factory()->make());
        $this->get('/prototipo/no-existe')->assertNotFound();
    }

    public function test_login_form_posts_to_a_relative_path_behind_the_https_proxy(): void
    {
        $this->withoutVite();

        $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'hidromap.example'])
            ->get('/acceso-ambiental')
            ->assertOk()
            ->assertSee('action="/acceso-ambiental"', false)
            ->assertDontSee('action="http://', false);
    }
}
