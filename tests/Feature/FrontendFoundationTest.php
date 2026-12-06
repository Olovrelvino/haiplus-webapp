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

    public function test_auth_shortcuts_and_phase_one_policy_pages_are_accessible(): void
    {
        $this->get('/login')->assertRedirect('/#/login');
        $this->get('/register')->assertRedirect('/#/register');
        $this->postJson('/login')->assertMethodNotAllowed();
        $this->postJson('/register')->assertMethodNotAllowed();

        foreach (['ketentuan-program', 'data-progres', 'leaderboard'] as $slug) {
            $this->get("/kebijakan/{$slug}")
                ->assertOk()
                ->assertSee('HAI+', false)
                ->assertSee('Catatan pra-rilis', false);
        }

        $this->get('/kebijakan/tidak-ada')->assertNotFound();
    }
}
