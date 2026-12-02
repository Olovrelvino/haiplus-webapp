<?php

namespace Tests\Feature;

use Tests\TestCase;

class FrontendFoundationTest extends TestCase
{
    public function test_root_serves_the_frontend_host_and_local_font_assets(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="id">', false)
            ->assertSee('id="app"', false)
            ->assertSee('class="skip-link"', false)
            ->assertSee('Plus Jakarta Sans', false)
            ->assertSee('font-display: swap', false)
            ->assertSee('/build/assets/app-', false)
            ->assertDontSee('Laravel has an incredibly rich ecosystem');
    }
}
