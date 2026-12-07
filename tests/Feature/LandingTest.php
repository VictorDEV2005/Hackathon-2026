<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_landing_page_is_available(): void
    {
        $this->withoutVite();

        $this->get('/inicio')
            ->assertOk()
            ->assertSee('HidroMap')
            ->assertSee('Gestiona el agua, protege el futuro');
    }

    public function test_public_landing_routes_show_the_demo_model(): void
    {
        $this->withoutVite();

        foreach (['/', '/inicio'] as $path) {
            $this->get($path)
                ->assertOk()
                ->assertSee('<model-viewer', false)
                ->assertSee('src="'.asset('models/presa-demo.glb').'"', false);
        }

        $this->assertFileExists(public_path('models/presa-demo.glb'));
    }

    public function test_landing_page_shows_memberships(): void
    {
        $this->withoutVite();

        $response = $this->get('/inicio')->assertOk();

        foreach (config('membresias') as $membresia) {
            $response->assertSee($membresia['name']);
        }

        $response->assertSee('id="membresias"', false);
    }

    public function test_landing_page_links_to_the_login(): void
    {
        $this->withoutVite();

        $this->get('/inicio')
            ->assertOk()
            ->assertSee('href="'.route('login', [], false).'"', false);
    }
}
