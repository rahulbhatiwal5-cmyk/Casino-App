<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawalRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_withdraw(): void
    {
        $this->post(route('wallet.withdrawals.store'), ['amount' => 500, 'upi_id' => 'me@demo'])->assertRedirect(route('login'));
    }

    public function test_withdraw_tab_shows_the_demo_warning_and_withdraw_form(): void
    {
        $response = $this->withoutVite()->actingAs(User::factory()->withBalance(1500)->create())->get(route('wallet', ['tab' => 'withdraw']));

        $response->assertOk();
        $response->assertSee('no real money is ever paid out');
        $response->assertSee('href="'.route('wallet', ['tab' => 'withdraw']).'" aria-current="page"', false);
        $response->assertSee('You can withdraw up to');
        $response->assertSeeInOrder(['name="amount"', 'name="upi_id"', 'Request withdrawal'], false);
        $response->assertDontSee('name="utr"', false);
    }

    public function test_requesting_a_withdrawal_holds_the_coins_until_the_admin_reviews_it(): void
    {
        $player = User::factory()->withBalance(1500)->create();

        $response = $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 600, 'upi_id' => ' Rahul.Demo@Demo ']);

        $response->assertRedirect(route('wallet', ['tab' => 'withdraw']));
        $response->assertSessionHas('status', 'Withdrawal of ₹600 requested. The coins are on hold until the admin reviews it.');
        $this->assertSame(900, $player->fresh()->balance);
        $this->assertDatabaseHas('withdrawal_requests', ['user_id' => $player->id, 'amount' => 600, 'upi_id' => 'rahul.demo@demo', 'status' => 'pending']);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $player->id,
            'type' => WalletTransactionType::Withdrawal,
            'amount' => -600,
            'balance_after' => 900,
        ]);
    }

    public function test_wallet_shows_the_coins_on_hold_while_a_withdrawal_is_pending(): void
    {
        $player = User::factory()->withBalance(900)->create();
        WithdrawalRequest::factory()->for($player)->create(['amount' => 600, 'upi_id' => 'rahul@demo']);

        $this->withoutVite()->actingAs($player)->get(route('wallet', ['tab' => 'withdraw']))
            ->assertSee('₹600 is on hold')
            ->assertSee('To rahul@demo')
            ->assertDontSee('Request withdrawal');
    }

    public function test_cannot_withdraw_more_than_the_balance(): void
    {
        $player = User::factory()->withBalance(300)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 500, 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'Not enough balance for this withdrawal.']);

        $this->assertSame(300, $player->fresh()->balance);
        $this->assertDatabaseCount('withdrawal_requests', 0);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_only_one_withdrawal_can_wait_for_review_at_a_time(): void
    {
        $player = User::factory()->withBalance(1000)->create();
        WithdrawalRequest::factory()->for($player)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 200, 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'You already have a withdrawal waiting for review.']);

        $this->assertSame(1000, $player->fresh()->balance);
        $this->assertDatabaseCount('withdrawal_requests', 1);
    }

    public function test_amount_must_be_within_limits_and_upi_id_well_formed(): void
    {
        $this->actingAs(User::factory()->withBalance(1000)->create())
            ->post(route('wallet.withdrawals.store'), ['amount' => 50, 'upi_id' => 'not a upi id'])
            ->assertSessionHasErrors([
                'amount' => 'The amount field must be between 100 and 50000.',
                'upi_id' => 'Enter a UPI ID like yourname@demo.',
            ]);
    }

    public function test_bots_cannot_withdraw(): void
    {
        $bot = User::factory()->bot()->withBalance(1000)->create();

        $this->actingAs($bot)->post(route('wallet.withdrawals.store'), ['amount' => 200, 'upi_id' => 'bot@demo'])->assertForbidden();
        $this->assertSame(1000, $bot->fresh()->balance);
    }
}
