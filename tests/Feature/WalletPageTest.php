<?php

namespace Tests\Feature;

use App\Enums\DepositStatus;
use App\Enums\WalletTransactionType;
use App\Models\Bet;
use App\Models\DepositRequest;
use App\Models\Round;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Models\WithdrawalRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_shows_the_balance_first_then_buttons_to_the_add_money_and_withdraw_pages(): void
    {
        $response = $this->withoutVite()->actingAs(User::factory()->withBalance(1500)->create(['name' => 'Asha Verma']))->get(route('wallet'));

        $response->assertOk();
        $response->assertSee('No real money');
        $response->assertSeeInOrder([
            'Total balance',
            '1,500',
            'Asha Verma',
            'href="'.route('wallet.deposits.create').'"',
            'Add Money',
            'href="'.route('wallet.withdrawals.create').'"',
            'Withdraw',
            'History',
            'No transactions yet.',
        ], false);
        $response->assertDontSee('name="amount"', false);
        $response->assertDontSee('name="utr"', false);
    }

    public function test_withdraw_button_opens_the_wagering_popup_while_wagering_is_pending(): void
    {
        $player = User::factory()->withBalance(1500)->withWagering(75)->create();

        $response = $this->withoutVite()->actingAs($player)->get(route('wallet'));

        $response->assertOk();
        $response->assertSee('Wagering left');
        $response->assertSee('data-open-wagering-dialog', false);
        $response->assertSee('id="wageringDialog"', false);
        $response->assertSee('₹75');
        $response->assertDontSee('href="'.route('wallet.withdrawals.create').'"', false);
    }

    public function test_player_picks_which_history_to_see_from_the_tabs(): void
    {
        $response = $this->withoutVite()->actingAs(User::factory()->create())->get(route('wallet'));

        $response->assertSeeInOrder([
            'class="history-tabs"',
            'class="history-tab is-active" href="'.route('wallet').'" aria-current="page"',
            'All',
            'href="'.route('wallet', ['history' => 'deposits']).'"',
            'Add Money',
            'href="'.route('wallet', ['history' => 'withdrawals']).'"',
            'Withdraw',
            'href="'.route('wallet', ['history' => 'bets']).'"',
            'Bets',
        ], false);
    }

    public function test_wallet_history_lists_transactions_newest_first(): void
    {
        $player = User::factory()->withBalance(700)->create();
        WalletTransaction::factory()->for($player)->create(['type' => WalletTransactionType::Deposit, 'amount' => 1000, 'balance_after' => 1000, 'description' => 'Deposit approved']);
        WalletTransaction::factory()->for($player)->create(['type' => WalletTransactionType::Bet, 'amount' => -300, 'balance_after' => 700, 'description' => 'Bet on round 12']);

        $this->withoutVite()->actingAs($player)->get(route('wallet'))
            ->assertSee('2 transactions')
            ->assertSeeInOrder(['History', 'Today', 'Bet placed', 'Bet on round 12', '−₹300', 'Bal ₹700', 'Money added', '+₹1,000', 'Bal ₹1,000']);
    }

    public function test_add_money_tab_lists_only_the_players_add_money_requests_with_their_status(): void
    {
        $player = User::factory()->create();
        DepositRequest::factory()->for($player)->create(['amount' => 500, 'utr' => '111122223333', 'created_at' => now()->subHour()]);
        DepositRequest::factory()->for($player)->create(['amount' => 800, 'utr' => '444455556666', 'status' => DepositStatus::Rejected, 'admin_note' => 'UTR not found']);
        WithdrawalRequest::factory()->for($player)->create(['amount' => 200, 'upi_id' => 'asha@demo']);
        DepositRequest::factory()->create(['amount' => 9999]);

        $this->withoutVite()->actingAs($player)->get(route('wallet', ['history' => 'deposits']))
            ->assertSee('2 requests')
            ->assertSeeInOrder(['UTR 444455556666', 'UTR not found', '+₹800', 'Rejected', 'UTR 111122223333', '+₹500', 'Pending'])
            ->assertDontSee('asha@demo')
            ->assertDontSee('₹9,999');
    }

    public function test_withdraw_tab_lists_only_the_players_withdrawals_with_their_status(): void
    {
        $player = User::factory()->create();
        WithdrawalRequest::factory()->for($player)->create(['amount' => 200, 'upi_id' => 'asha@demo']);
        DepositRequest::factory()->for($player)->create(['utr' => '111122223333']);

        $this->withoutVite()->actingAs($player)->get(route('wallet', ['history' => 'withdrawals']))
            ->assertSeeInOrder(['To asha@demo', '−₹200', 'Pending'])
            ->assertDontSee('111122223333');
    }

    public function test_bets_tab_lists_only_the_players_bets_with_their_outcome(): void
    {
        $player = User::factory()->create();
        $round = Round::factory()->settled(['taj', 'taj', 'flag'])->startingAt(now()->subMinutes(5))->create();
        Bet::factory()->for($player)->for($round)->create(['symbol' => 'taj', 'amount' => 100, 'matches' => 2, 'payout' => 300]);
        Bet::factory()->for($round)->create(['symbol' => 'flag', 'amount' => 777]);

        $this->withoutVite()->actingAs($player)->get(route('wallet', ['history' => 'bets']))
            ->assertSee('1 bet')
            ->assertSeeInOrder(['Taj', '₹100', 'Taj · Taj · Flag', '+₹300', 'Won'])
            ->assertDontSee('₹777');
    }

    public function test_each_tab_explains_when_it_is_empty_and_an_unknown_tab_falls_back_to_all(): void
    {
        $player = User::factory()->create();

        $this->withoutVite()->actingAs($player)->get(route('wallet', ['history' => 'deposits']))->assertSee('No add money requests yet.');
        $this->withoutVite()->actingAs($player)->get(route('wallet', ['history' => 'withdrawals']))->assertSee('No withdrawals yet.');
        $this->withoutVite()->actingAs($player)->get(route('wallet', ['history' => 'bets']))->assertSee('No bets yet.');
        $this->withoutVite()->actingAs($player)->get(route('wallet', ['history' => 'nope']))
            ->assertOk()
            ->assertSee('No transactions yet.')
            ->assertSee('class="history-tab is-active" href="'.route('wallet').'"', false);
        $this->withoutVite()->actingAs($player)->get(route('wallet').'?history[]=bets')->assertOk()->assertSee('No transactions yet.');
    }

    public function test_bottom_nav_keeps_wallet_highlighted_on_the_add_money_and_withdraw_pages(): void
    {
        $player = User::factory()->create();

        foreach (['wallet.deposits.create', 'wallet.withdrawals.create'] as $routeName) {
            $this->withoutVite()->actingAs($player)->get(route($routeName))
                ->assertSee('class="bottom-nav-item is-active" href="'.route('wallet').'" aria-current="page"', false);
        }
    }
}
