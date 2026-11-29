<?php

namespace Tests\Feature;

use App\Enums\Symbol;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-27 10:00:00');
    }

    public function test_ranks_real_players_and_bots_in_this_round_by_total_bet_with_each_symbol_they_bet_on(): void
    {
        $round = app(RoundManager::class)->current();
        $player = User::factory()->create(['name' => 'Rahul']);
        $bot = User::factory()->bot()->create(['name' => 'Aman Verma']);
        $earlierRoundPlayer = User::factory()->create(['name' => 'Priya']);
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 40]);
        Bet::factory()->for($round)->for($bot)->create(['symbol' => Symbol::Flag, 'amount' => 300]);
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Eent, 'amount' => 70]);
        Bet::factory()->for(Round::factory())->for($earlierRoundPlayer)->create(['symbol' => Symbol::Taj, 'amount' => 900]);

        $this->actingAs($player)->getJson(route('game.leaderboard'))
            ->assertOk()
            ->assertExactJson([
                'round_id' => $round->id,
                'players_count' => 2,
                'players' => [
                    ['name' => 'Aman Verma', 'amount' => 300, 'bets' => [['symbol' => 'flag', 'amount' => 300]], 'is_you' => false],
                    ['name' => 'Rahul', 'amount' => 110, 'bets' => [['symbol' => 'taj', 'amount' => 40], ['symbol' => 'eent', 'amount' => 70]], 'is_you' => true],
                ],
            ]);
    }

    public function test_game_state_counts_everyone_playing_this_round_once(): void
    {
        $round = app(RoundManager::class)->current();
        $player = User::factory()->create();
        Bet::factory()->for($round)->for($player)->count(2)->create();
        Bet::factory()->for($round)->for(User::factory()->bot())->create();
        Bet::factory()->for(Round::factory())->create();

        $this->getJson(route('game.state'))->assertJsonPath('live_players', 2);
    }
}
