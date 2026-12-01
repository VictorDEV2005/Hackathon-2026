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
            ->assertSee('HydroMap')
            ->assertSee('Gestiona el agua, protege el futuro');
    }

    public function test_landing_page_shows_subscription_plans(): void
    {
        $this->withoutVite();

        $response = $this->get('/inicio')->assertOk();

        foreach (config('plans') as $plan) {
            $response->assertSee($plan['name']);
        }

        $response
            ->assertSee('id="plans"', false)
            ->assertSee('Precios ilustrativos para la demostración.');
    }

    public function test_landing_page_links_to_the_system(): void
    {
        $this->withoutVite();

        $this->get('/inicio')
            ->assertOk()
            ->assertSee('href="'.route('prototype.show', 'dashboard', false).'"', false);
    }
}
