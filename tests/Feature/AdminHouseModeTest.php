<?php

namespace Tests\Feature;

use App\Enums\Symbol;
use App\Game\DiceRoller;
use App\Game\PlaceBet;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\GameSetting;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHouseModeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Round $round;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-27 10:00:00');
        $this->admin = User::factory()->admin()->create();
        $this->round = app(RoundManager::class)->current();
    }

    public function test_players_can_not_turn_house_mode_on(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.control.house-mode.update'), ['house_mode' => 1])
            ->assertForbidden();

        $this->assertFalse(GameSetting::current()->house_mode);
    }

    public function test_admin_can_turn_house_mode_on_and_off_from_the_control_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.control.show'))
            ->assertOk()
            ->assertSee('Turn house mode on');

        $this->actingAs($this->admin)
            ->from(route('admin.control.show'))
            ->put(route('admin.control.house-mode.update'), ['house_mode' => 1])
            ->assertRedirect(route('admin.control.show'))
            ->assertSessionHas('status');

        $this->assertTrue(GameSetting::current()->house_mode);
        $this->actingAs($this->admin)->get(route('admin.control.show'))
            ->assertSee('Turn house mode off')
            ->assertSee('House mode is on: the dice will land where real players win the least.');

        $this->actingAs($this->admin)->put(route('admin.control.house-mode.update'), ['house_mode' => 0])->assertSessionHasNoErrors();

        $this->assertFalse(GameSetting::current()->house_mode);
    }

    public function test_house_mode_needs_an_on_or_off_value(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.control.house-mode.update'), ['house_mode' => 'maybe'])
            ->assertSessionHasErrors('house_mode');
    }

    public function test_dice_land_on_the_symbol_no_real_player_bet_on_ignoring_bots_and_players_are_told(): void
    {
        GameSetting::current()->update(['house_mode' => true]);
        $player = User::factory()->withBalance(1000)->create();
        app(PlaceBet::class)->handle($player, $this->round, Symbol::Chidi, 100);

        foreach ([Symbol::Taj, Symbol::LalPaan, Symbol::Hukum, Symbol::Flag] as $symbol) {
            Bet::factory()->for($this->round)->create(['symbol' => $symbol, 'amount' => 50]);
        }

        Bet::factory()->for($this->round)->for(User::factory()->bot())->create(['symbol' => Symbol::Eent, 'amount' => 5000]);

        $this->travel(58)->seconds();
        $this->getJson(route('game.state'))
            ->assertJsonPath('round.dice', ['eent', 'eent', 'eent'])
            ->assertJsonPath('round.result_set_by_admin', true);

        $this->assertTrue($this->round->fresh()->house_mode_result);
        $this->assertSame(900, $player->fresh()->balance);
    }

    public function test_when_every_symbol_has_real_bets_the_smallest_stake_wins(): void
    {
        GameSetting::current()->update(['house_mode' => true]);

        foreach (Symbol::cases() as $symbol) {
            Bet::factory()->for($this->round)->create(['symbol' => $symbol, 'amount' => $symbol === Symbol::Hukum ? 10 : 100]);
        }

        app(RoundManager::class)->settle($this->round);

        $this->assertSame([Symbol::Hukum, Symbol::Hukum, Symbol::Hukum], $this->round->fresh()->dice->all());
    }

    public function test_dice_set_by_hand_win_over_house_mode(): void
    {
        GameSetting::current()->update(['house_mode' => true]);
        Bet::factory()->for($this->round)->create(['symbol' => Symbol::Taj, 'amount' => 100]);

        $this->actingAs($this->admin)->put(route('admin.control.result.update', $this->round), ['dice' => ['taj', 'taj', 'taj']]);
        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame([Symbol::Taj, Symbol::Taj, Symbol::Taj], $settledRound->dice->all());
        $this->assertFalse($settledRound->house_mode_result);
    }

    public function test_with_house_mode_off_the_dice_roll_randomly(): void
    {
        Bet::factory()->for($this->round)->create(['symbol' => Symbol::Flag, 'amount' => 100]);
        $this->app->instance(DiceRoller::class, new class extends DiceRoller
        {
            public function roll(): array
            {
                return [Symbol::Flag, Symbol::Flag, Symbol::Flag];
            }
        });

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame([Symbol::Flag, Symbol::Flag, Symbol::Flag], $settledRound->dice->all());
        $this->assertFalse($settledRound->house_mode_result);
        $this->assertFalse($settledRound->hasResultSetByAdmin());
    }
}
