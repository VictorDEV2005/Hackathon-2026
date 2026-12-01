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

    public function test_landing_page_shows_the_full_membership(): void
    {
        $this->withoutVite();

        $this->get('/inicio')->assertOk()
            ->assertSee('id="membresia"', false)
            ->assertSee('Membresía integral')
            ->assertSee('HidroMap 3D')
            ->assertDontSee('Plan 2');
    }

    public function test_landing_page_links_to_the_login(): void
    {
        $this->withoutVite();

        $this->get('/inicio')
            ->assertOk()
            ->assertSee('href="'.route('login', [], false).'"', false);
    }
}
