<?php

namespace Tests\Feature;

use App\Enums\ResultMode;
use App\Enums\Symbol;
use App\Game\DiceRoller;
use App\Game\PlaceBet;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\GameMode;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModesTest extends TestCase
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

    public function test_players_can_not_change_modes(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.modes.index'))->assertForbidden();
        $this->actingAs(User::factory()->create())->put(route('admin.modes.update'), $this->modesForm([ResultMode::House]))->assertForbidden();

        $this->assertTrue(GameMode::enabledInPriorityOrder()->isEmpty());
    }

    public function test_modes_page_lists_every_mode_in_priority_order(): void
    {
        $this->actingAs($this->admin)->get(route('admin.modes.index'))
            ->assertOk()
            ->assertSeeInOrder(['Fever mode', 'New player win', 'House mode', 'Random mode'])
            ->assertSee('name="modes[new_player_win][winning_rounds]"', false)
            ->assertSee('action="'.route('admin.modes.update').'"', false);
    }

    public function test_admin_switches_modes_on_and_sets_their_priority(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.modes.index'))
            ->put(route('admin.modes.update'), $this->modesForm([ResultMode::House, ResultMode::NewPlayerWin], winningRounds: 5))
            ->assertRedirect(route('admin.modes.index'))
            ->assertSessionHas('status', 'Modes saved: House mode → New player win. Changes apply from the next roll.');

        $this->assertSame([ResultMode::House, ResultMode::NewPlayerWin], GameMode::enabledInPriorityOrder()->pluck('mode')->all());
        $this->assertSame(5, GameMode::query()->where('mode', ResultMode::NewPlayerWin)->sole()->setting('winning_rounds'));

        $this->actingAs($this->admin)->get(route('admin.control.show'))
            ->assertSee('Manage modes')
            ->assertSee('Modes on: House mode → New player win.');
    }

    public function test_every_mode_needs_a_different_priority(): void
    {
        $form = $this->modesForm([ResultMode::House]);
        $form['modes']['random']['priority'] = $form['modes']['house']['priority'];

        $this->actingAs($this->admin)->put(route('admin.modes.update'), $form)
            ->assertSessionHasErrors(['modes.house.priority' => 'Give every mode a different priority number.']);

        $this->assertTrue(GameMode::enabledInPriorityOrder()->isEmpty());
    }

    public function test_a_mode_missing_from_the_table_is_added_switched_off_and_last(): void
    {
        GameMode::query()->where('mode', ResultMode::Random)->delete();

        $this->actingAs($this->admin)->get(route('admin.modes.index'))->assertOk();

        $randomMode = GameMode::query()->where('mode', ResultMode::Random)->sole();
        $this->assertFalse($randomMode->is_enabled);
        $this->assertSame(4, $randomMode->priority);
    }

    public function test_house_mode_lands_on_the_symbol_no_real_player_bet_on_ignoring_bots(): void
    {
        $this->turnOn(ResultMode::House);
        $player = User::factory()->withBalance(1000)->create();
        app(PlaceBet::class)->handle($player, $this->round, Symbol::Chidi, 100);

        foreach ([Symbol::Taj, Symbol::LalPaan, Symbol::Hukum, Symbol::Flag] as $symbol) {
            Bet::factory()->for($this->round)->create(['symbol' => $symbol, 'amount' => 50]);
        }

        Bet::factory()->for($this->round)->for(User::factory()->bot())->create(['symbol' => Symbol::Eent, 'amount' => 5000]);

        $this->travel(58)->seconds();
        $this->getJson(route('game.state'))
            ->assertJsonPath('round.dice', ['eent', 'eent', 'eent'])
            ->assertJsonMissingPath('round.result_set_by_admin');

        $this->assertSame([ResultMode::House], $this->round->fresh()->result_modes->all());
        $this->assertSame(900, $player->fresh()->balance);
    }

    public function test_house_mode_picks_the_smallest_stake_when_every_symbol_has_real_bets(): void
    {
        $this->turnOn(ResultMode::House);

        foreach (Symbol::cases() as $symbol) {
            Bet::factory()->for($this->round)->create(['symbol' => $symbol, 'amount' => $symbol === Symbol::Hukum ? 10 : 100]);
        }

        app(RoundManager::class)->settle($this->round);

        $this->assertSame([Symbol::Hukum, Symbol::Hukum, Symbol::Hukum], $this->round->fresh()->dice->all());
    }

    public function test_house_mode_with_no_real_bets_rolls_fairly_and_is_not_marked(): void
    {
        $this->turnOn(ResultMode::House);
        Bet::factory()->for($this->round)->for(User::factory()->bot())->create(['symbol' => Symbol::Taj]);
        $this->fixRoll(Symbol::Taj);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame([Symbol::Taj, Symbol::Taj, Symbol::Taj], $settledRound->dice->all());
        $this->assertNull($settledRound->result_modes);
        $this->assertFalse($settledRound->hasResultSetByAdmin());
    }

    public function test_dice_set_by_hand_win_over_every_mode(): void
    {
        $this->turnOn(ResultMode::NewPlayerWin, ResultMode::House);
        Bet::factory()->for($this->round)->create(['symbol' => Symbol::Taj, 'amount' => 100]);

        $this->actingAs($this->admin)->put(route('admin.control.result.update', $this->round), ['dice' => ['flag', 'flag', 'flag']]);
        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame([Symbol::Flag, Symbol::Flag, Symbol::Flag], $settledRound->dice->all());
        $this->assertNull($settledRound->result_modes);
        $this->assertTrue($settledRound->hasResultSetByAdmin());
    }

    public function test_with_every_mode_off_the_dice_roll_randomly(): void
    {
        Bet::factory()->for($this->round)->create(['symbol' => Symbol::Flag, 'amount' => 100]);
        $this->fixRoll(Symbol::Flag);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame([Symbol::Flag, Symbol::Flag, Symbol::Flag], $settledRound->dice->all());
        $this->assertNull($settledRound->result_modes);
        $this->assertFalse($settledRound->hasResultSetByAdmin());
    }

    public function test_new_player_wins_their_first_rounds(): void
    {
        $this->turnOn(ResultMode::NewPlayerWin);
        $newPlayer = User::factory()->create();
        Bet::factory()->for($newPlayer)->count(2)->create();
        Bet::factory()->for($this->round)->for($newPlayer)->create(['symbol' => Symbol::LalPaan, 'amount' => 100, 'payout' => 0]);
        $this->fixRoll(Symbol::Eent);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertGreaterThan(0, $settledRound->matchesFor(Symbol::LalPaan));
        $this->assertSame([ResultMode::NewPlayerWin], $settledRound->result_modes->all());
        $this->assertTrue($settledRound->hasResultSetByAdmin());
    }

    public function test_after_their_winning_rounds_a_player_is_left_to_the_next_mode(): void
    {
        $this->turnOn(ResultMode::NewPlayerWin, ResultMode::House);
        $player = User::factory()->create();
        Bet::factory()->for($player)->count(3)->create();
        Bet::factory()->for($this->round)->for($player)->create(['symbol' => Symbol::LalPaan, 'amount' => 100]);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame(0, $settledRound->matchesFor(Symbol::LalPaan));
        $this->assertSame([ResultMode::House], $settledRound->result_modes->all());
    }

    public function test_the_number_of_winning_rounds_is_up_to_the_admin(): void
    {
        $this->turnOn(ResultMode::NewPlayerWin, ResultMode::House);
        GameMode::query()->where('mode', ResultMode::NewPlayerWin)->update(['settings' => ['winning_rounds' => 5]]);
        $player = User::factory()->create();
        Bet::factory()->for($player)->count(4)->create();
        Bet::factory()->for($this->round)->for($player)->create(['symbol' => Symbol::LalPaan, 'amount' => 100]);

        app(RoundManager::class)->settle($this->round);

        $this->assertGreaterThan(0, $this->round->fresh()->matchesFor(Symbol::LalPaan));
    }

    public function test_new_player_win_first_then_house_mode_makes_the_new_player_win_and_everyone_else_lose(): void
    {
        $this->turnOn(ResultMode::NewPlayerWin, ResultMode::House);
        $newPlayer = User::factory()->withBalance(1000)->create();
        $regularPlayer = User::factory()->withBalance(1000)->create();
        Bet::factory()->for($regularPlayer)->count(3)->create();

        app(PlaceBet::class)->handle($newPlayer, $this->round, Symbol::Taj, 100);
        app(PlaceBet::class)->handle($regularPlayer, $this->round, Symbol::Chidi, 100);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame(1, $settledRound->matchesFor(Symbol::Taj));
        $this->assertSame(0, $settledRound->matchesFor(Symbol::Chidi));
        $this->assertSame([ResultMode::NewPlayerWin, ResultMode::House], $settledRound->result_modes->all());
        $this->assertSame(1100, $newPlayer->fresh()->balance);
        $this->assertSame(900, $regularPlayer->fresh()->balance);
    }

    public function test_house_mode_first_overrules_new_player_win(): void
    {
        $this->turnOn(ResultMode::House, ResultMode::NewPlayerWin);
        $newPlayer = User::factory()->withBalance(1000)->create();
        app(PlaceBet::class)->handle($newPlayer, $this->round, Symbol::Taj, 100);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame(0, $settledRound->matchesFor(Symbol::Taj));
        $this->assertSame([ResultMode::House], $settledRound->result_modes->all());
        $this->assertSame(900, $newPlayer->fresh()->balance);
    }

    public function test_random_mode_first_rolls_fairly_and_ignores_the_modes_below_it(): void
    {
        $this->turnOn(ResultMode::Random, ResultMode::House);
        Bet::factory()->for($this->round)->create(['symbol' => Symbol::Hukum, 'amount' => 100]);
        $this->fixRoll(Symbol::Hukum);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame([Symbol::Hukum, Symbol::Hukum, Symbol::Hukum], $settledRound->dice->all());
        $this->assertNull($settledRound->result_modes);
        $this->assertFalse($settledRound->hasResultSetByAdmin());
    }

    public function test_random_mode_after_new_player_win_stops_house_mode(): void
    {
        $this->turnOn(ResultMode::NewPlayerWin, ResultMode::Random, ResultMode::House);
        $newPlayer = User::factory()->create();
        Bet::factory()->for($this->round)->for($newPlayer)->create(['symbol' => Symbol::Flag, 'amount' => 100]);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertGreaterThan(0, $settledRound->matchesFor(Symbol::Flag));
        $this->assertSame([ResultMode::NewPlayerWin], $settledRound->result_modes->all());
    }

    public function test_fever_mode_makes_every_real_player_win(): void
    {
        $this->turnOn(ResultMode::Fever, ResultMode::House);
        $regularPlayer = User::factory()->withBalance(1000)->create();
        $otherPlayer = User::factory()->withBalance(1000)->create();
        Bet::factory()->for($regularPlayer)->count(30)->create();

        app(PlaceBet::class)->handle($regularPlayer, $this->round, Symbol::Taj, 100);
        app(PlaceBet::class)->handle($regularPlayer, $this->round, Symbol::Flag, 100);
        app(PlaceBet::class)->handle($otherPlayer, $this->round, Symbol::Chidi, 100);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertGreaterThan(1000, $regularPlayer->fresh()->balance);
        $this->assertGreaterThan(1000, $otherPlayer->fresh()->balance);
        $this->assertContains(ResultMode::Fever, $settledRound->result_modes->all());
        $this->assertTrue($settledRound->hasResultSetByAdmin());
    }

    public function test_fever_mode_makes_as_many_players_win_as_the_dice_allow(): void
    {
        $this->turnOn(ResultMode::Fever);

        foreach ([Symbol::Chidi, Symbol::Taj, Symbol::LalPaan, Symbol::Hukum] as $symbol) {
            Bet::factory()->for($this->round)->create(['symbol' => $symbol, 'amount' => 100]);
        }

        app(RoundManager::class)->settle($this->round);

        $this->assertSame(3, Bet::query()->whereBelongsTo($this->round)->where('payout', '>', 100)->count());
    }

    public function test_fever_mode_ignores_bots(): void
    {
        $this->turnOn(ResultMode::Fever);
        Bet::factory()->for($this->round)->for(User::factory()->bot())->create(['symbol' => Symbol::Taj]);
        $this->fixRoll(Symbol::Eent);

        app(RoundManager::class)->settle($this->round);

        $settledRound = $this->round->fresh();
        $this->assertSame([Symbol::Eent, Symbol::Eent, Symbol::Eent], $settledRound->dice->all());
        $this->assertNull($settledRound->result_modes);
    }

    /**
     * Switch on exactly these modes, first one highest priority.
     */
    private function turnOn(ResultMode ...$modes): void
    {
        $this->actingAs($this->admin)->put(route('admin.modes.update'), $this->modesForm($modes))->assertSessionHasNoErrors();
    }

    /**
     * The modes form with $enabledModes switched on in that order and the rest off after them.
     *
     * @param  list<ResultMode>  $enabledModes
     * @return array{modes: array<string, array<string, int>>}
     */
    private function modesForm(array $enabledModes, int $winningRounds = 3): array
    {
        $orderedModes = [...$enabledModes, ...array_filter(ResultMode::cases(), fn (ResultMode $mode): bool => ! in_array($mode, $enabledModes, true))];
        $modes = [];

        foreach (array_values($orderedModes) as $index => $mode) {
            $modes[$mode->value] = ['is_enabled' => (int) in_array($mode, $enabledModes, true), 'priority' => $index + 1];
        }

        $modes[ResultMode::NewPlayerWin->value]['winning_rounds'] = $winningRounds;

        return ['modes' => $modes];
    }

    /**
     * Make a fair roll always land on three of $symbol.
     */
    private function fixRoll(Symbol $symbol): void
    {
        $this->app->instance(DiceRoller::class, new class($symbol) extends DiceRoller
        {
            public function __construct(private Symbol $symbol) {}

            public function roll(): array
            {
                return array_fill(0, self::DICE_COUNT, $this->symbol);
            }
        });
    }
}
