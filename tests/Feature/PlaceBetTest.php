<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaceBetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-27 10:00:00');
    }

    public function test_guest_cannot_bet(): void
    {
        $this->postJson(route('game.bets.store'), ['symbol' => 'taj', 'amount' => 100])->assertUnauthorized();

        $this->assertDatabaseCount('bets', 0);
    }

    public function test_player_bet_is_saved_and_the_stake_leaves_the_wallet(): void
    {
        $player = User::factory()->withBalance(500)->create();

        $response = $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'lal-paan', 'amount' => 120]);

        $response->assertCreated();
        $response->assertExactJson(['bet' => ['symbol' => 'lal-paan', 'amount' => 120], 'balance' => 380, 'wagering_remaining' => 0]);
        $this->assertSame(380, $player->fresh()->balance);
        $this->assertDatabaseHas('bets', ['user_id' => $player->id, 'symbol' => 'lal-paan', 'amount' => 120, 'payout' => null]);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $player->id,
            'type' => WalletTransactionType::Bet,
            'amount' => -120,
            'balance_after' => 380,
        ]);
    }

    public function test_each_bet_lowers_the_wagering_until_it_reaches_zero(): void
    {
        $player = User::factory()->withBalance(500)->withWagering(150)->create();

        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'taj', 'amount' => 100])
            ->assertCreated()
            ->assertJson(['wagering_remaining' => 50]);
        $this->getJson(route('game.state'))->assertJsonPath('player.wagering_remaining', 50);

        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'flag', 'amount' => 80])
            ->assertCreated()
            ->assertJson(['wagering_remaining' => 0]);
        $this->assertSame(0, $player->fresh()->wagering_remaining);
    }

    public function test_a_refused_bet_does_not_lower_the_wagering(): void
    {
        $player = User::factory()->withBalance(50)->withWagering(100)->create();

        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'taj', 'amount' => 80])->assertUnprocessable();

        $this->assertSame(100, $player->fresh()->wagering_remaining);
    }

    public function test_bets_are_refused_in_the_last_five_seconds_of_the_countdown(): void
    {
        $player = User::factory()->withBalance(500)->create();
        $this->getJson(route('game.state'));

        $this->travel(54)->seconds();
        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'taj', 'amount' => 100])->assertCreated();

        $this->travel(1)->seconds();
        $response = $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'taj', 'amount' => 100]);

        $response->assertUnprocessable();
        $response->assertExactJson(['message' => 'Bets are closed for this round.']);
        $this->assertSame(400, $player->fresh()->balance);
    }

    public function test_a_player_can_place_at_most_two_bets_per_round(): void
    {
        $player = User::factory()->withBalance(500)->create();
        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'taj', 'amount' => 100])->assertCreated();
        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'flag', 'amount' => 100])->assertCreated();

        $response = $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'eent', 'amount' => 100]);

        $response->assertUnprocessable();
        $response->assertExactJson(['message' => 'You can place only 2 bets per round.']);
        $this->assertSame(300, $player->fresh()->balance);
    }

    public function test_the_bet_limit_resets_in_the_next_round(): void
    {
        $player = User::factory()->withBalance(500)->create();
        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'taj', 'amount' => 100]);
        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'flag', 'amount' => 100]);

        $this->travel(63)->seconds();

        $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'eent', 'amount' => 100])->assertCreated();
    }

    public function test_bet_larger_than_the_balance_is_refused_and_nothing_is_saved(): void
    {
        $player = User::factory()->withBalance(50)->create();

        $response = $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'taj', 'amount' => 60]);

        $response->assertUnprocessable();
        $response->assertExactJson(['message' => 'Not enough balance. Add money to your wallet.']);
        $this->assertSame(50, $player->fresh()->balance);
        $this->assertDatabaseCount('bets', 0);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_unknown_symbol_and_bet_below_minimum_are_rejected(): void
    {
        $player = User::factory()->withBalance(500)->create();

        $response = $this->actingAs($player)->postJson(route('game.bets.store'), ['symbol' => 'joker', 'amount' => 5]);

        $response->assertJsonValidationErrors([
            'symbol' => 'The selected symbol is invalid.',
            'amount' => 'The amount field must be at least 10.',
        ]);
        $this->assertDatabaseCount('bets', 0);
    }
}
