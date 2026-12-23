<?php

namespace Tests\Feature;

use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepositRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login_from_the_wallet(): void
    {
        $this->get(route('wallet'))->assertRedirect(route('login'));
        $this->get(route('wallet.deposits.create'))->assertRedirect(route('login'));
        $this->post(route('wallet.deposits.store'), ['amount' => 500, 'utr' => '123456789012'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('deposit_requests', 0);
    }

    public function test_add_money_page_starts_with_the_players_name_and_an_amount_field(): void
    {
        $response = $this->actingAs(User::factory()->withBalance(1500)->create(['name' => 'Asha Verma']))->get(route('wallet.deposits.create'));

        $response->assertOk();
        $response->assertSee('Balance: ₹1,500');
        $response->assertSee('No real money');
        $response->assertSee('href="'.route('wallet').'"', false);
        $response->assertSeeInOrder(['Adding to', 'Asha Verma', 'name="amount"', 'data-quick-amount="500"', 'Next', 'data-qr-loader', 'Generating QR code'], false);
        $response->assertSee('action="'.route('wallet.deposits.create').'"', false);
        $response->assertDontSee('name="utr"', false);
        $response->assertDontSee('Demo QR code (not a real payment code)');
        $response->assertDontSee('class="history-tabs"', false);
        $response->assertDontSee('Request withdrawal');
    }

    public function test_next_shows_the_qr_and_only_the_utr_field_for_the_chosen_amount(): void
    {
        $response = $this->actingAs(User::factory()->create(['name' => 'Asha Verma']))
            ->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 750]));

        $response->assertOk();
        $response->assertSeeInOrder(['Adding to Asha Verma', '₹750', 'Change', 'Demo QR code (not a real payment code)', 'name="amount" value="750"', 'name="utr"', 'Submit request'], false);
        $response->assertSee('href="'.route('wallet.deposits.create', ['amount' => 750]).'"', false);
        $response->assertDontSee('class="qr-loader"', false);
    }

    public function test_next_with_an_amount_outside_the_limits_goes_back_to_the_amount_step(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 50]));

        $response->assertRedirect(route('wallet.deposits.create'));
        $response->assertSessionHasErrors(['amount' => 'The amount field must be between 100 and 50000.']);
    }

    public function test_change_amount_link_keeps_the_amount_in_the_first_step(): void
    {
        $this->actingAs(User::factory()->create())->get(route('wallet.deposits.create', ['amount' => 750]))
            ->assertSeeInOrder(['name="amount"', 'value="750"', 'data-deposit-amount'], false);
    }

    public function test_after_submitting_the_player_sees_a_success_popup_on_the_wallet(): void
    {
        $player = User::factory()->create(['name' => 'Asha Verma']);

        $this->actingAs($player)->post(route('wallet.deposits.store'), ['amount' => 2500, 'utr' => '123456789012']);

        $this->actingAs($player)->get(route('wallet'))
            ->assertSee('id="depositSuccess"', false)
            ->assertSeeInOrder(['Request Sent!', '₹2,500', 'Asha Verma', '123456789012', 'Waiting for approval'])
            ->assertDontSee('class="wallet-status"', false);

        $this->actingAs($player)->get(route('wallet'))->assertDontSee('id="depositSuccess"', false);
    }

    public function test_player_submits_a_utr_and_the_request_waits_for_the_admin(): void
    {
        $player = User::factory()->create();

        $response = $this->actingAs($player)->post(route('wallet.deposits.store'), ['amount' => 500, 'utr' => '1234 5678 9012']);

        $response->assertRedirect(route('wallet', ['history' => 'deposits']));
        $response->assertSessionHas('status', 'Request sent! Money will be added once the admin verifies your UTR.');
        $response->assertSessionHas('depositSubmitted', ['amount' => 500, 'utr' => '123456789012', 'coupon_code' => null, 'bonus_amount' => 0]);
        $this->assertDatabaseHas('deposit_requests', ['user_id' => $player->id, 'amount' => 500, 'utr' => '123456789012', 'status' => 'pending']);
        $this->assertSame(0, $player->fresh()->balance);
    }

    public function test_utr_must_be_twelve_digits_and_amount_within_limits(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('wallet.deposits.store'), ['amount' => 50, 'utr' => '12345']);

        $response->assertSessionHasErrors([
            'amount' => 'The amount field must be between 100 and 50000.',
            'utr' => 'The UTR number must be exactly 12 digits.',
        ]);
    }

    public function test_the_same_utr_cannot_be_submitted_twice(): void
    {
        DepositRequest::factory()->create(['utr' => '123456789012']);

        $response = $this->actingAs(User::factory()->create())->post(route('wallet.deposits.store'), ['amount' => 500, 'utr' => '123456789012']);

        $response->assertSessionHasErrors(['utr' => 'This UTR number has already been submitted.']);
        $this->assertDatabaseCount('deposit_requests', 1);
    }

    public function test_bets_and_deposit_requests_have_no_rate_limit(): void
    {
        $player = User::factory()->create();

        foreach (range(1, 40) as $attempt) {
            $this->actingAs($player)->postJson(route('game.bets.store'), [])->assertUnprocessable();
            $this->actingAs($player)->post(route('wallet.deposits.store'), [])->assertSessionHasErrors('amount');
        }

        $this->actingAs($player)
            ->post(route('wallet.deposits.store'), ['amount' => 500, 'utr' => '123456789012'])
            ->assertRedirect(route('wallet', ['history' => 'deposits']));
        $this->assertDatabaseCount('deposit_requests', 1);
    }
}
