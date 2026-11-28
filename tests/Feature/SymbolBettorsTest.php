<?php

namespace Tests\Feature;

use App\Enums\Symbol;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SymbolBettorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-27 10:00:00');
    }

    public function test_lists_real_players_and_bots_on_the_symbol_this_round_biggest_total_first(): void
    {
        $round = app(RoundManager::class)->current();
        $player = User::factory()->create(['name' => 'Rahul']);
        $bot = User::factory()->bot()->create(['name' => 'Aman Verma']);
        $otherPlayer = User::factory()->create(['name' => 'Priya']);
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 40]);
        Bet::factory()->for($round)->for($bot)->create(['symbol' => Symbol::Taj, 'amount' => 100]);
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Taj, 'amount' => 70]);
        Bet::factory()->for($round)->for($otherPlayer)->create(['symbol' => Symbol::Flag, 'amount' => 500]);
        Bet::factory()->for(Round::factory())->for($otherPlayer)->create(['symbol' => Symbol::Taj, 'amount' => 900]);

        $response = $this->getJson(route('game.symbols.bettors', 'taj'));

        $response->assertOk();
        $response->assertExactJson([
            'round_id' => $round->id,
            'symbol' => 'taj',
            'bettors' => [
                ['name' => 'Rahul', 'amount' => 110, 'is_you' => false],
                ['name' => 'Aman Verma', 'amount' => 100, 'is_you' => false],
            ],
        ]);
    }

    public function test_marks_the_signed_in_players_own_entry(): void
    {
        $round = app(RoundManager::class)->current();
        $player = User::factory()->create(['name' => 'Rahul']);
        Bet::factory()->for($round)->for($player)->create(['symbol' => Symbol::Eent, 'amount' => 50]);

        $this->actingAs($player)
            ->getJson(route('game.symbols.bettors', 'eent'))
            ->assertJsonPath('bettors', [['name' => 'Rahul', 'amount' => 50, 'is_you' => true]]);
    }

    public function test_unknown_symbol_is_not_found(): void
    {
        $this->getJson('/game/symbols/joker/bettors')->assertNotFound();
    }
}
