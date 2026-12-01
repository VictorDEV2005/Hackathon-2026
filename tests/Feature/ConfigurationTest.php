<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_configuration_requires_an_authenticated_session(): void
    {
        $this->withoutVite();

        $this->get('/prototipo/configuracion')->assertRedirect(route('login'));
    }
}
