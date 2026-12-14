<?php

namespace Tests\Feature;

use App\Enums\Symbol;
use App\Enums\WalletTransactionType;
use App\Game\DiceRoller;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\GameSetting;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GameRoundTest extends TestCase
{
    use RefreshDatabase;

    private const ROUND_START = '2026-11-27 10:00:00';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(self::ROUND_START);
    }

    /**
     * Make the next dice roll land on the given faces.
     *
     * @param  list<string>  $faces
     */
    private function fixDice(array $faces): void
    {
        $this->app->instance(DiceRoller::class, new class(array_map(Symbol::from(...), $faces)) extends DiceRoller
        {
            /**
             * @param  list<Symbol>  $faces
             */
            public function __construct(private array $faces) {}

            public function roll(): array
            {
                return $this->faces;
            }
        });
    }

    public function test_state_opens_a_round_with_the_default_60_second_countdown_bet_lock_hop_and_result_time(): void
    {
        $response = $this->getJson(route('game.state'));

        $startsAt = now()->getTimestampMs();
        $response->assertOk();
        $response->assertJsonPath('round.starts_at', $startsAt);
        $response->assertJsonPath('round.betting_closes_at', $startsAt + 55_000);
        $response->assertJsonPath('round.result_at', $startsAt + 60_000);
        $response->assertJsonPath('round.ends_at', $startsAt + 63_000);
        $response->assertJsonPath('round.dice', null);
        $response->assertJsonPath('player', null);
        $this->assertDatabaseCount('rounds', 1);
    }

    public function test_requests_during_a_round_share_it_and_the_next_round_starts_when_it_ends(): void
    {
        $firstRound = $this->getJson(route('game.state'))->json('round');

        $this->travel(62)->seconds();
        $this->assertSame($firstRound['id'], $this->getJson(route('game.state'))->json('round.id'));

        $this->travel(1)->seconds();
        $nextRound = $this->getJson(route('game.state'))->json('round');
        $this->assertSame($firstRound['id'] + 1, $nextRound['id']);
        $this->assertSame($firstRound['ends_at'], $nextRound['starts_at']);
    }

    public function test_after_a_long_pause_the_next_round_starts_from_now(): void
    {
        $this->getJson(route('game.state'));

        $this->travel(10)->minutes();

        $this->getJson(route('game.state'))->assertJsonPath('round.starts_at', now()->getTimestampMs());
    }

    public function test_the_admin_timer_setting_applies_from_the_next_round(): void
    {
        $this->getJson(route('game.state'));
        GameSetting::current()->update(['countdown_seconds' => 10]);

        $this->getJson(route('game.state'))->assertJsonPath('round.result_at', now()->addSeconds(60)->getTimestampMs());

        $this->travel(63)->seconds();
        $response = $this->getJson(route('game.state'));

        $startsAt = now()->getTimestampMs();
        $response->assertJsonPath('round.starts_at', $startsAt);
        $response->assertJsonPath('round.betting_closes_at', $startsAt + 5_000);
        $response->assertJsonPath('round.result_at', $startsAt + 10_000);
        $response->assertJsonPath('round.ends_at', $startsAt + 13_000);
    }

    public function test_dice_stay_hidden_until_two_seconds_before_the_countdown_ends(): void
    {
        $this->fixDice(['taj', 'flag', 'eent']);
        $this->getJson(route('game.state'));

        $this->travelTo(now()->addSeconds(57));
        $this->getJson(route('game.state'))->assertJsonPath('round.dice', null);

        $this->travelTo(now()->addSecond());
        $this->getJson(route('game.state'))->assertJsonPath('round.dice', ['taj', 'flag', 'eent']);
    }

    /**
     * @return array<string, array{list<string>, int}>
     */
    public static function payouts(): array
    {
        return [
            'symbol on no dice loses the stake' => [['flag', 'eent', 'hukum'], 0],
            'symbol on one die pays 2x' => [['taj', 'eent', 'hukum'], 200],
            'symbol on two dice pays 3x' => [['taj', 'taj', 'hukum'], 300],
            'symbol on all three dice pays 4x' => [['taj', 'taj', 'taj'], 400],
        ];
    }

    /**
     * @param  list<string>  $dice
     */
    #[DataProvider('payouts')]
    public function test_settling_pays_the_stake_times_matches_plus_one(array $dice, int $expectedPayout): void
    {
        $this->fixDice($dice);
        $round = app(RoundManager::class)->current();
        $player = User::factory()->withBalance(900)->create();
        $bet = Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 100]);

        $this->travel(58)->seconds();
        app(RoundManager::class)->sync();

        $this->assertSame($expectedPayout, $bet->fresh()->payout);
        $this->assertSame(900 + $expectedPayout, $player->fresh()->balance);
    }

    public function test_a_winner_with_two_bets_gets_one_wallet_credit_for_the_total(): void
    {
        $this->fixDice(['taj', 'flag', 'flag']);
        $round = app(RoundManager::class)->current();
        $player = User::factory()->create();
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 100]);
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Flag, 'amount' => 50]);

        $this->travel(58)->seconds();
        app(RoundManager::class)->sync();

        $this->assertSame(350, $player->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $player->id,
            'type' => WalletTransactionType::Win,
            'amount' => 350,
            'balance_after' => 350,
            'reference_type' => $round->getMorphClass(),
            'reference_id' => $round->id,
        ]);
    }

    public function test_a_round_is_only_paid_out_once(): void
    {
        $this->fixDice(['taj', 'taj', 'taj']);
        $round = app(RoundManager::class)->current();
        $player = User::factory()->create();
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 100]);

        $this->travel(58)->seconds();
        app(RoundManager::class)->sync();
        $this->assertFalse(app(RoundManager::class)->settle($round));

        $this->assertSame(400, $player->fresh()->balance);
    }

    public function test_state_shows_players_and_total_per_symbol_counting_real_players_and_bots(): void
    {
        $round = app(RoundManager::class)->current();
        $player = User::factory()->create();
        $bot = User::factory()->bot()->create();
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 100]);
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 50]);
        Bet::factory()->for($round)->for($bot)->create(['symbol' => Symbol::Taj, 'amount' => 30]);
        Bet::factory()->for(Round::factory())->for($bot)->create(['symbol' => Symbol::Taj, 'amount' => 999]);

        $response = $this->getJson(route('game.state'));

        $response->assertJsonPath('totals.taj', ['players' => 2, 'amount' => 180]);
        $response->assertJsonPath('totals.flag', ['players' => 0, 'amount' => 0]);
    }

    public function test_state_includes_the_signed_in_players_balance_and_bets_for_this_round(): void
    {
        $round = app(RoundManager::class)->current();
        $player = User::factory()->withBalance(500)->create();
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Hukum, 'amount' => 40]);

        $response = $this->actingAs($player)->getJson(route('game.state'));

        $response->assertJsonPath('player', [
            'balance' => 500,
            'wagering_remaining' => 0,
            'bets' => [['symbol' => 'hukum', 'amount' => 40, 'payout' => null]],
        ]);
    }

    public function test_state_serves_the_shared_totals_from_the_cache_until_the_game_loop_refreshes_them(): void
    {
        $round = app(RoundManager::class)->current();
        $this->getJson(route('game.state'));
        Bet::factory()->for($round)->for(User::factory())->create(['symbol' => Symbol::Taj, 'amount' => 100]);

        $this->getJson(route('game.state'))->assertJsonPath('totals.taj', ['players' => 0, 'amount' => 0]);

        $this->artisan('game:run', ['--once' => true])->assertSuccessful();

        $this->getJson(route('game.state'))->assertJsonPath('totals.taj', ['players' => 1, 'amount' => 100]);
    }

    public function test_state_reports_this_requests_server_time_while_the_snapshot_is_cached(): void
    {
        $this->getJson(route('game.state'));

        $this->travel(1)->seconds();

        $this->getJson(route('game.state'))->assertJsonPath('server_time', now()->getTimestampMs());
    }

    public function test_state_shows_a_bet_the_player_just_placed_while_the_snapshot_is_cached(): void
    {
        $round = app(RoundManager::class)->current();
        $player = User::factory()->create();
        $this->actingAs($player)->getJson(route('game.state'));
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Hukum, 'amount' => 40]);

        $response = $this->actingAs($player)->getJson(route('game.state'));

        $response->assertJsonPath('player.bets', [['symbol' => 'hukum', 'amount' => 40, 'payout' => null]]);
    }

    public function test_history_lists_the_last_five_results_newest_first_once_they_are_shown(): void
    {
        foreach (range(10, 5, -1) as $minutesAgo) {
            Round::factory()->settled(['taj', 'taj', 'taj'])->startingAt(now()->subMinutes($minutesAgo))->create();
        }
        $latestShownRound = Round::factory()->settled(['flag', 'flag', 'flag'])->startingAt(now()->subMinutes(2))->create();
        Round::factory()->settled(['eent', 'eent', 'eent'])->startingAt(now()->subSeconds(58))->create();

        $history = $this->getJson(route('game.state'))->json('history');

        $this->assertCount(5, $history);
        $this->assertSame(['round_id' => $latestShownRound->id, 'dice' => ['flag', 'flag', 'flag'], 'set_by_admin' => false], $history[0]);
    }
}
