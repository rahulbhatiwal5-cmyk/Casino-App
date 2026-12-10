<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WithdrawalRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_withdraw(): void
    {
        $this->post(route('wallet.withdrawals.store'), ['amount' => 500, 'method' => 'upi', 'upi_id' => 'me@demo'])->assertRedirect(route('login'));
    }

    public function test_step_one_asks_for_the_amount_shows_the_tax_and_lets_the_player_pick_upi_or_bank(): void
    {
        $response = $this->withoutVite()->actingAs(User::factory()->withBalance(1500)->create())->get(route('wallet.withdrawals.create'));

        $response->assertOk();
        $response->assertSee('no real money is ever paid out');
        $response->assertSee('Balance: ₹1,500');
        $response->assertSee('href="'.route('wallet').'"', false);
        $response->assertSee('You can withdraw up to ₹1,500');
        $response->assertSeeInOrder([
            'name="step" value="details"',
            'name="amount"',
            'data-tax-percent="5"',
            'Tax (5%)',
            'You will receive',
            'name="method" value="upi"',
            'UPI',
            'name="method" value="bank"',
            'Bank account',
            'Next',
            'data-step-loader',
        ], false);
        $response->assertDontSee('name="upi_id"', false);
        $response->assertDontSee('id="withdrawalReview"', false);
    }

    public function test_coming_back_to_change_keeps_the_amount_tax_and_method(): void
    {
        $this->withoutVite()->actingAs(User::factory()->withBalance(1500)->create())
            ->get(route('wallet.withdrawals.create', ['amount' => 600, 'method' => 'bank']))
            ->assertSee('value="600"', false)
            ->assertSeeInOrder(['−₹<span data-tax-out>30</span>', '₹<span data-receive-out>570</span>'], false)
            ->assertSee('value="bank" required checked', false);
    }

    public function test_upi_details_step_asks_for_the_upi_id_with_an_optional_qr_and_a_confirmation_popup(): void
    {
        $response = $this->withoutVite()->actingAs(User::factory()->withBalance(1500)->create())
            ->get(route('wallet.withdrawals.create', ['step' => 'details', 'amount' => 600, 'method' => 'upi']));

        $response->assertOk();
        $response->assertSeeInOrder([
            'You will receive (UPI)',
            '₹570',
            'href="'.route('wallet.withdrawals.create', ['amount' => 600, 'method' => 'upi']).'"',
            '₹600 withdraw',
            '₹30 tax (5%)',
            'enctype="multipart/form-data"',
            'name="amount" value="600"',
            'name="method" value="upi"',
            'name="upi_id"',
            'Optional',
            'name="upi_qr"',
            'OK',
            'id="withdrawalReview"',
            'Confirm Withdrawal',
            '−₹30',
            '₹570',
            'data-review="upi_id"',
            'Edit',
            'Confirm',
        ], false);
        $response->assertDontSee('name="bank_account_number"', false);
    }

    public function test_bank_details_step_asks_for_the_account_holder_number_and_ifsc(): void
    {
        $this->withoutVite()->actingAs(User::factory()->withBalance(1500)->create())
            ->get(route('wallet.withdrawals.create', ['step' => 'details', 'amount' => 1000, 'method' => 'bank']))
            ->assertOk()
            ->assertSeeInOrder(['You will receive (Bank account)', '₹950', 'name="bank_account_name"', 'name="bank_account_number"', 'name="bank_ifsc"', 'data-review="bank_account_name"', 'data-review="bank_account_number"', 'data-review="bank_ifsc"'], false)
            ->assertDontSee('name="upi_id"', false);
    }

    public function test_details_step_sends_a_bad_amount_or_missing_method_back_to_step_one(): void
    {
        $player = User::factory()->withBalance(300)->create();

        $this->actingAs($player)->get(route('wallet.withdrawals.create', ['step' => 'details', 'amount' => 50]))
            ->assertRedirect(route('wallet.withdrawals.create'))
            ->assertSessionHasErrors(['amount' => 'The amount field must be between 200 and 50000.', 'method' => 'Choose UPI or bank account.']);

        $this->actingAs($player)->get(route('wallet.withdrawals.create', ['step' => 'details', 'amount' => 500, 'method' => 'bank']))
            ->assertRedirect(route('wallet.withdrawals.create'))
            ->assertSessionHasErrors(['amount' => 'Not enough balance for this withdrawal.']);
    }

    public function test_upi_withdrawal_holds_the_full_amount_takes_five_percent_tax_and_shows_the_success_popup(): void
    {
        $player = User::factory()->withBalance(1500)->create();

        $response = $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 600, 'method' => 'upi', 'upi_id' => ' Rahul.Demo@Demo ']);

        $response->assertRedirect(route('wallet.withdrawals.create'));
        $response->assertSessionHas('withdrawalSubmitted', ['amount' => 600, 'tax_amount' => 30, 'payout_amount' => 570, 'method' => 'UPI', 'payout_target' => 'rahul.demo@demo']);
        $this->assertSame(900, $player->fresh()->balance);
        $this->assertDatabaseHas('withdrawal_requests', [
            'user_id' => $player->id,
            'amount' => 600,
            'tax_amount' => 30,
            'payout_amount' => 570,
            'method' => 'upi',
            'upi_id' => 'rahul.demo@demo',
            'upi_qr_path' => null,
            'bank_account_number' => null,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $player->id,
            'type' => WalletTransactionType::Withdrawal,
            'amount' => -600,
            'balance_after' => 900,
            'description' => 'Withdrawal requested to rahul.demo@demo',
        ]);

        $this->withoutVite()->actingAs($player)->get(route('wallet.withdrawals.create'))
            ->assertSee('id="withdrawalSuccess"', false)
            ->assertSeeInOrder(['Request Sent!', '₹570', 'Withdrawn', '₹600', 'Tax (5%)', '−₹30', 'You will receive', '₹570', 'UPI', 'rahul.demo@demo', 'Waiting for approval']);
    }

    public function test_the_tax_is_rounded_up_to_a_whole_coin(): void
    {
        $player = User::factory()->withBalance(1000)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 201, 'method' => 'upi', 'upi_id' => 'me@demo']);

        $this->assertDatabaseHas('withdrawal_requests', ['amount' => 201, 'tax_amount' => 11, 'payout_amount' => 190]);
    }

    public function test_upi_withdrawal_can_include_a_qr_picture_saved_as_a_demo_copy(): void
    {
        Storage::fake('public');
        $player = User::factory()->withBalance(1000)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), [
            'amount' => 500,
            'method' => 'upi',
            'upi_id' => 'me@demo',
            'upi_qr' => UploadedFile::fake()->image('my-qr.jpg', 400, 400),
        ])->assertRedirect(route('wallet.withdrawals.create'));

        $withdrawalRequest = WithdrawalRequest::sole();
        $this->assertStringStartsWith('withdrawal-qr/', $withdrawalRequest->upi_qr_path);
        $this->assertStringEndsWith('.png', $withdrawalRequest->upi_qr_path);
        Storage::disk('public')->assertExists($withdrawalRequest->upi_qr_path);
    }

    public function test_qr_picture_is_thrown_away_when_the_withdrawal_fails(): void
    {
        Storage::fake('public');
        $player = User::factory()->withBalance(200)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), [
            'amount' => 500,
            'method' => 'upi',
            'upi_id' => 'me@demo',
            'upi_qr' => UploadedFile::fake()->image('my-qr.png', 300, 300),
        ])->assertSessionHasErrors(['amount' => 'Not enough balance for this withdrawal.']);

        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_bank_withdrawal_saves_the_account_details_and_ignores_upi_fields(): void
    {
        $player = User::factory()->withBalance(2000)->create();

        $response = $this->actingAs($player)->post(route('wallet.withdrawals.store'), [
            'amount' => 1000,
            'method' => 'bank',
            'bank_account_name' => '  Asha   Verma ',
            'bank_account_number' => '1234 5678 9012',
            'bank_ifsc' => 'demo0123456',
            'upi_id' => 'ignored@demo',
        ]);

        $response->assertSessionHas('withdrawalSubmitted.payout_target', 'Bank ••9012');
        $this->assertDatabaseHas('withdrawal_requests', [
            'user_id' => $player->id,
            'amount' => 1000,
            'tax_amount' => 50,
            'payout_amount' => 950,
            'method' => 'bank',
            'upi_id' => null,
            'bank_account_name' => 'Asha Verma',
            'bank_account_number' => '123456789012',
            'bank_ifsc' => 'DEMO0123456',
        ]);
        $this->assertSame(1000, $player->fresh()->balance);
    }

    public function test_each_method_requires_its_own_details(): void
    {
        $player = User::factory()->withBalance(1000)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 500, 'method' => 'upi', 'upi_id' => 'not a upi id', 'upi_qr' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors(['upi_id' => 'Enter a UPI ID like yourname@demo.', 'upi_qr']);

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 500, 'method' => 'bank', 'bank_account_name' => '1234', 'bank_account_number' => '12ab', 'bank_ifsc' => 'SBIN123'])
            ->assertSessionHasErrors([
                'bank_account_name' => 'Use only letters, spaces and dots in the name.',
                'bank_account_number' => 'The account number field must be between 9 and 18 digits.',
                'bank_ifsc' => 'Enter an 11 character IFSC code like DEMO0123456.',
            ]);

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 500, 'method' => 'cash'])
            ->assertSessionHasErrors('method');

        $this->assertDatabaseCount('withdrawal_requests', 0);
    }

    public function test_page_shows_the_coins_on_hold_while_a_withdrawal_is_pending(): void
    {
        $player = User::factory()->withBalance(900)->create();
        WithdrawalRequest::factory()->for($player)->create(['amount' => 600, 'upi_id' => 'rahul@demo']);

        $this->withoutVite()->actingAs($player)->get(route('wallet.withdrawals.create'))
            ->assertSee('₹600 is on hold')
            ->assertSee('you get ₹570 after tax')
            ->assertSee('To rahul@demo')
            ->assertDontSee('name="step" value="details"', false);
    }

    public function test_cannot_withdraw_more_than_the_balance(): void
    {
        $player = User::factory()->withBalance(300)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 500, 'method' => 'upi', 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'Not enough balance for this withdrawal.']);

        $this->assertSame(300, $player->fresh()->balance);
        $this->assertDatabaseCount('withdrawal_requests', 0);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_only_one_withdrawal_can_wait_for_review_at_a_time(): void
    {
        $player = User::factory()->withBalance(1000)->create();
        WithdrawalRequest::factory()->for($player)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 200, 'method' => 'upi', 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'You already have a withdrawal waiting for review.']);

        $this->assertSame(1000, $player->fresh()->balance);
        $this->assertDatabaseCount('withdrawal_requests', 1);
    }

    public function test_amount_must_be_within_limits(): void
    {
        $this->actingAs(User::factory()->withBalance(1000)->create())
            ->post(route('wallet.withdrawals.store'), ['amount' => 50, 'method' => 'upi', 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'The amount field must be between 200 and 50000.']);
    }

    public function test_amount_below_two_hundred_is_refused(): void
    {
        $this->actingAs(User::factory()->withBalance(1000)->create())
            ->post(route('wallet.withdrawals.store'), ['amount' => 199, 'method' => 'upi', 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'The amount field must be between 200 and 50000.']);

        $this->assertDatabaseCount('withdrawal_requests', 0);
    }

    public function test_cannot_withdraw_until_the_wagering_is_complete(): void
    {
        $player = User::factory()->withBalance(1000)->withWagering(50)->create();

        $this->actingAs($player)->post(route('wallet.withdrawals.store'), ['amount' => 500, 'method' => 'upi', 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'Complete your wagering first: bet ₹50 more to withdraw.']);

        $this->actingAs($player)->get(route('wallet.withdrawals.create', ['step' => 'details', 'amount' => 500, 'method' => 'upi']))
            ->assertRedirect(route('wallet.withdrawals.create'))
            ->assertSessionHasErrors(['amount' => 'Complete your wagering first: bet ₹50 more to withdraw.']);

        $this->assertSame(1000, $player->fresh()->balance);
        $this->assertDatabaseCount('withdrawal_requests', 0);
    }

    public function test_withdraw_page_opens_the_wagering_popup_instead_of_the_form_while_wagering_is_pending(): void
    {
        $player = User::factory()->withBalance(1000)->withWagering(50)->create();

        $this->withoutVite()->actingAs($player)->get(route('wallet.withdrawals.create'))
            ->assertOk()
            ->assertSee('Wagering pending: bet ₹50 more')
            ->assertSee('id="wageringDialog"', false)
            ->assertSee('data-open-on-load', false)
            ->assertDontSee('name="step" value="details"', false);
    }

    public function test_bots_cannot_withdraw(): void
    {
        $bot = User::factory()->bot()->withBalance(1000)->create();

        $this->actingAs($bot)->post(route('wallet.withdrawals.store'), ['amount' => 200, 'method' => 'upi', 'upi_id' => 'bot@demo'])->assertForbidden();
        $this->assertSame(1000, $bot->fresh()->balance);
    }
}
