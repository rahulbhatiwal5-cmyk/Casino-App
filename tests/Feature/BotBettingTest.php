<?php

namespace Tests\Feature;

use App\Enums\Symbol;
use App\Game\BotBettor;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\BotSetting;
use App\Models\GameSetting;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BotBettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-27 10:00:00');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function botSettings(array $overrides = []): void
    {
        BotSetting::current()->update([
            'is_enabled' => true,
            'bots_per_time_slot' => $this->slots([1, 0, 1, 0, 1]),
            'min_bet_amount' => 20,
            'max_bet_amount' => 50,
            'max_bets_per_bot' => 2,
            ...$overrides,
        ]);
    }

    public function test_by_the_last_betting_second_the_configured_number_of_active_bots_have_bet_within_the_amount_range(): void
    {
        $this->botSettings();
        $activeBots = User::factory()->bot()->count(4)->create();
        $inactiveBot = User::factory()->bot()->inactive()->create();
        $round = app(RoundManager::class)->current();

        $this->travel(54)->seconds();
        app(BotBettor::class)->placeBets($round);

        $bets = Bet::query()->whereBelongsTo($round)->get();
        $this->assertSame(3, $bets->unique('user_id')->count());
        $this->assertTrue($bets->every(fn (Bet $bet) => $activeBots->contains('id', $bet->user_id)));
        $this->assertFalse($bets->contains('user_id', $inactiveBot->id));
        $this->assertTrue($bets->every(fn (Bet $bet) => $bet->amount >= 20 && $bet->amount <= 50 && $bet->amount % 10 === 0));
        $this->assertTrue($bets->countBy('user_id')->every(fn (int $betCount) => $betCount <= 2));
        $this->assertSame(4 * 10000 - $bets->sum('amount'), (int) User::query()->bots()->active()->sum('balance'));
    }

    public function test_bots_do_not_bet_when_switched_off_in_the_admin_panel(): void
    {
        $this->botSettings(['is_enabled' => false]);
        User::factory()->bot()->count(3)->create();
        $round = app(RoundManager::class)->current();

        $this->travel(54)->seconds();

        $this->assertSame(0, app(BotBettor::class)->placeBets($round));
    }

    public function test_bots_do_not_bet_after_betting_closes(): void
    {
        $this->botSettings();
        User::factory()->bot()->count(3)->create();
        $round = app(RoundManager::class)->current();

        $this->travel(55)->seconds();

        $this->assertSame(0, app(BotBettor::class)->placeBets($round));
    }

    public function test_bots_without_enough_balance_sit_the_round_out(): void
    {
        $this->botSettings(['bots_per_time_slot' => $this->slots([0, 0, 0, 0, 1])]);
        $brokeBot = User::factory()->bot()->create(['balance' => 10]);
        $round = app(RoundManager::class)->current();

        $this->travel(54)->seconds();

        $this->assertSame(0, app(BotBettor::class)->placeBets($round));
        $this->assertSame(10, $brokeBot->fresh()->balance);
    }

    public function test_each_time_slot_gets_its_own_number_of_bots(): void
    {
        $this->botSettings(['bots_per_time_slot' => $this->slots([1, 2, 0, 3, 4])]);
        User::factory()->bot()->count(12)->create();
        $round = app(RoundManager::class)->current();

        $botsBetBySecond = [];
        foreach ([9, 19, 29, 39, 54] as $second) {
            $this->travelTo($round->starts_at->addSeconds($second));
            app(BotBettor::class)->placeBets($round);
            $botsBetBySecond[$second] = $this->botsThatBet($round);
        }

        $this->assertSame([9 => 1, 19 => 3, 29 => 3, 39 => 6, 54 => 10], $botsBetBySecond);
    }

    public function test_no_bot_bets_before_its_time_slot_starts(): void
    {
        $this->botSettings(['bots_per_time_slot' => $this->slots([0, 0, 0, 0, 5])]);
        User::factory()->bot()->count(5)->create();
        $round = app(RoundManager::class)->current();

        $this->travelTo($round->starts_at->addSeconds(39));
        app(BotBettor::class)->placeBets($round);

        $this->assertSame(0, $this->botsThatBet($round));
    }

    public function test_time_slots_shrink_to_fit_a_shorter_timer(): void
    {
        GameSetting::current()->update(['countdown_seconds' => 30]);
        $this->botSettings(['bots_per_time_slot' => $this->slots([2, 0, 0, 0, 3])]);
        User::factory()->bot()->count(5)->create();
        $round = app(RoundManager::class)->current();

        $this->travelTo($round->starts_at->addSeconds(4));
        app(BotBettor::class)->placeBets($round);
        $this->assertSame(2, $this->botsThatBet($round));

        $this->travelTo($round->starts_at->addMilliseconds(24500));
        app(BotBettor::class)->placeBets($round);
        $this->assertSame(5, $this->botsThatBet($round));
    }

    public function test_slots_are_scaled_down_when_there_are_not_enough_active_bots(): void
    {
        $this->botSettings(['bots_per_time_slot' => $this->slots([10, 10, 10, 10, 10])]);
        User::factory()->bot()->count(5)->create();
        $round = app(RoundManager::class)->current();

        $this->travel(54)->seconds();
        app(BotBettor::class)->placeBets($round);

        $this->assertSame([1, 1, 1, 1, 1], $round->fresh()->bot_slot_targets);
        $this->assertSame(5, $this->botsThatBet($round));
    }

    public function test_bots_only_bet_on_symbols_with_a_weight(): void
    {
        $this->botSettings([
            'bots_per_time_slot' => $this->slots([0, 0, 0, 0, 6]),
            'symbol_weights' => [...array_fill_keys(Symbol::values(), 0), Symbol::Taj->value => 10],
        ]);
        User::factory()->bot()->count(6)->create();
        $round = app(RoundManager::class)->current();

        $this->travel(54)->seconds();
        app(BotBettor::class)->placeBets($round);

        $bets = Bet::query()->whereBelongsTo($round)->get();
        $this->assertCount(6, $bets);
        $this->assertTrue($bets->every(fn (Bet $bet) => $bet->symbol === Symbol::Taj));
    }

    public function test_game_loop_command_runs_a_tick(): void
    {
        $this->artisan('game:run', ['--once' => true])->assertSuccessful();

        $this->assertDatabaseCount('rounds', 1);
    }

    /**
     * The same min and max for every time slot, so the bot count is exact.
     *
     * @param  list<int>  $botCounts
     * @return list<array{min: int, max: int}>
     */
    private function slots(array $botCounts): array
    {
        return array_map(fn (int $count): array => ['min' => $count, 'max' => $count], $botCounts);
    }

    private function botsThatBet(Round $round): int
    {
        return Bet::query()->whereBelongsTo($round)->distinct()->count('user_id');
    }
}
