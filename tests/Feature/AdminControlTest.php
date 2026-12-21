<?php

namespace Tests\Feature;

use App\Enums\Symbol;
use App\Game\PlaceBet;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminControlTest extends TestCase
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

    public function test_control_page_shows_what_real_players_bet_on_each_symbol(): void
    {
        $asha = User::factory()->withBalance(1000)->create(['name' => 'Asha Player']);
        $ravi = User::factory()->withBalance(1000)->create(['name' => 'Ravi Player']);
        $bot = User::factory()->bot()->create(['name' => 'Bot Bettor']);
        app(PlaceBet::class)->handle($asha, $this->round, Symbol::Taj, 120);
        app(PlaceBet::class)->handle($ravi, $this->round, Symbol::Taj, 30);
        app(PlaceBet::class)->handle($ravi, $this->round, Symbol::Hukum, 50);
        app(PlaceBet::class)->handle($bot, $this->round, Symbol::Taj, 400);

        $response = $this->actingAs($this->admin)->get(route('admin.control.show'));

        $response->assertOk();
        $symbolTotals = collect($response->viewData('symbolTotals'))->keyBy(fn (array $total) => $total['symbol']->value);
        $this->assertSame(['players' => 2, 'playerAmount' => 150, 'botAmount' => 400], array_slice($symbolTotals['taj'], 1));
        $this->assertSame(['players' => 1, 'playerAmount' => 50, 'botAmount' => 0], array_slice($symbolTotals['hukum'], 1));
        $this->assertSame(3, $response->viewData('playerBets')->count());
        $response->assertSee('Asha Player');
        $response->assertSee('Ravi Player');
        $response->assertDontSee('Bot Bettor');
    }

    public function test_live_endpoint_returns_the_current_round_numbers(): void
    {
        $this->actingAs($this->admin)->get(route('admin.control.live'))
            ->assertOk()
            ->assertSee('data-live-round="'.$this->round->id.'"', false)
            ->assertSee('No real player has bet this round yet.');
    }

    public function test_the_round_lands_on_the_dice_the_admin_set_without_marking_the_round_for_players(): void
    {
        $player = User::factory()->withBalance(1000)->create();
        app(PlaceBet::class)->handle($player, $this->round, Symbol::Flag, 100);

        $this->actingAs($this->admin)
            ->put(route('admin.control.result.update', $this->round), ['dice' => ['flag', 'flag', 'eent']])
            ->assertSessionHasNoErrors();

        $this->getJson(route('game.state'))
            ->assertJsonPath('round.dice', null)
            ->assertJsonMissingPath('round.result_set_by_admin');

        $this->travel(58)->seconds();
        $this->getJson(route('game.state'))
            ->assertJsonPath('round.dice', ['flag', 'flag', 'eent'])
            ->assertJsonMissingPath('round.result_set_by_admin');

        $this->assertSame(1000 - 100 + 300, $player->fresh()->balance);
        $this->assertSame($this->admin->id, $this->round->fresh()->admin_dice_set_by);

        $this->travel(2)->seconds();
        $this->getJson(route('game.state'))->assertJsonPath('history.0', ['round_id' => $this->round->id, 'dice' => ['flag', 'flag', 'eent']]);
        $this->assertTrue($this->round->fresh()->hasResultSetByAdmin());
    }

    public function test_admin_can_clear_the_picked_dice_so_the_round_rolls_randomly(): void
    {
        $this->actingAs($this->admin)->put(route('admin.control.result.update', $this->round), ['dice' => ['taj', 'taj', 'taj']]);
        $this->actingAs($this->admin)->delete(route('admin.control.result.destroy', $this->round))->assertSessionHasNoErrors();

        $this->travel(58)->seconds();
        app(RoundManager::class)->settleDueRounds();

        $round = $this->round->fresh();
        $this->assertNull($round->admin_dice);
        $this->assertNull($round->admin_dice_set_by);
        $this->assertFalse($round->hasResultSetByAdmin());
    }

    public function test_dice_can_not_be_set_once_they_are_rolled(): void
    {
        $this->travel(58)->seconds();
        app(RoundManager::class)->settleDueRounds();
        $rolledDice = $this->round->fresh()->dice;

        $this->actingAs($this->admin)
            ->put(route('admin.control.result.update', $this->round), ['dice' => ['taj', 'taj', 'taj']])
            ->assertSessionHasErrors(['dice' => "Round #{$this->round->id}'s dice are already rolled."]);

        $round = $this->round->fresh();
        $this->assertNull($round->admin_dice);
        $this->assertEquals($rolledDice, $round->dice);
    }

    public function test_the_result_needs_three_valid_symbols(): void
    {
        $this->actingAs($this->admin)
            ->put(route('admin.control.result.update', $this->round), ['dice' => ['taj', 'joker']])
            ->assertSessionHasErrors([
                'dice' => 'The dice field must contain 3 items.',
                'dice.1' => 'The selected die 2 is invalid.',
            ]);

        $this->assertNull($this->round->fresh()->admin_dice);
    }

    public function test_players_can_not_use_the_control_module(): void
    {
        $player = User::factory()->withBalance(100)->create();

        $this->actingAs($player)->get(route('admin.control.show'))->assertForbidden();
        $this->actingAs($player)->put(route('admin.control.result.update', $this->round), ['dice' => ['taj', 'taj', 'taj']])->assertForbidden();

        $this->assertNull($this->round->fresh()->admin_dice);
        $this->assertSame(0, Bet::query()->count());
    }
}
