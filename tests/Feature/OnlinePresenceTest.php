<?php

namespace Tests\Feature;

use App\Game\OnlinePresence;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OnlinePresenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(12, 0, 0));
    }

    public function test_admin_dashboard_shows_online_players_and_guests_separately(): void
    {
        $firstPlayer = User::factory()->create();
        $secondPlayer = User::factory()->create();

        $this->actingAs($firstPlayer)->getJson(route('game.state'))->assertOk();
        $this->actingAs($firstPlayer)->getJson(route('game.state'))->assertOk();
        $this->actingAs($secondPlayer)->getJson(route('game.state'))->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson(route('game.state'))->assertOk();
        $this->getJson(route('game.state'))->assertOk();
        $this->getJson(route('game.state'))->assertOk();

        $this->travel(OnlinePresence::WINDOW_SECONDS)->seconds();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Online players (logged in)', '2', 'Online guests', '3']);
    }

    public function test_a_guest_polling_repeatedly_is_counted_once(): void
    {
        $sessionCookie = $this->getJson(route('game.state'))->assertOk()->getCookie(config('session.cookie'));
        $this->withCredentials()->withCookie($sessionCookie->getName(), $sessionCookie->getValue())->getJson(route('game.state'))->assertOk();
        $this->withCredentials()->withCookie($sessionCookie->getName(), $sessionCookie->getValue())->getJson(route('game.state'))->assertOk();

        $this->travel(OnlinePresence::WINDOW_SECONDS)->seconds();

        $this->assertSame(['players' => 0, 'guests' => 1], app(OnlinePresence::class)->counts());
    }

    public function test_admins_are_not_counted_as_online_players(): void
    {
        $this->actingAs(User::factory()->admin()->create())->getJson(route('game.state'))->assertOk();

        $this->travel(OnlinePresence::WINDOW_SECONDS)->seconds();

        $this->assertSame(['players' => 0, 'guests' => 0], app(OnlinePresence::class)->counts());
    }

    public function test_visitors_who_stop_polling_drop_off(): void
    {
        $this->actingAs(User::factory()->create())->getJson(route('game.state'))->assertOk();

        $this->travel(OnlinePresence::WINDOW_SECONDS * 2)->seconds();

        $this->assertSame(['players' => 0, 'guests' => 0], app(OnlinePresence::class)->counts());
    }
}
