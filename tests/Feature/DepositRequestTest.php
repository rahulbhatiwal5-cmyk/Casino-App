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
        $this->post(route('wallet.deposits.store'), ['amount' => 500, 'utr' => '123456789012'])->assertRedirect(route('login'));

        $this->assertDatabaseCount('deposit_requests', 0);
    }

    public function test_wallet_page_shows_the_demo_warning_qr_and_add_money_form(): void
    {
        $response = $this->actingAs(User::factory()->withBalance(1500)->create())->get(route('wallet'));

        $response->assertOk();
        $response->assertSee('Balance: ₹1,500');
        $response->assertSee('No real money');
        $response->assertSee('Demo QR code (not a real payment code)');
        $response->assertSeeInOrder(['name="amount"', 'name="utr"'], false);
    }

    public function test_player_submits_a_utr_and_the_request_waits_for_the_admin(): void
    {
        $player = User::factory()->create();

        $response = $this->actingAs($player)->post(route('wallet.deposits.store'), ['amount' => 500, 'utr' => '1234 5678 9012']);

        $response->assertRedirect(route('wallet'));
        $response->assertSessionHas('status', 'Request sent! Money will be added once the admin verifies your UTR.');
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
}
