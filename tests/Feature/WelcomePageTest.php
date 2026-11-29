<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WelcomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_links_into_the_game_and_keeps_the_demo_notice(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('jhindi-mindi').'"', false)
            ->assertSee('ENTER GAME')
            ->assertSee('data-welcome-dice', false)
            ->assertSee('win 2x to 4x', false)
            ->assertSee('Educational demo project.')
            ->assertSee(route('register'));
    }

    public function test_signed_in_players_are_not_asked_to_register(): void
    {
        $this->actingAs(User::factory()->create())->get('/')
            ->assertOk()
            ->assertDontSee(route('register'));
    }
}
