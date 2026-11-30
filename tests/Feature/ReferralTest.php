<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferralTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_new_account_gets_its_own_invite_code(): void
    {
        $firstPlayer = User::factory()->create();
        $secondPlayer = User::factory()->create();

        $this->assertMatchesRegularExpression('/^[A-Z0-9]{8}$/', $firstPlayer->referral_code);
        $this->assertNotSame($firstPlayer->referral_code, $secondPlayer->referral_code);
        $this->assertSame(route('register', ['ref' => $firstPlayer->referral_code]), $firstPlayer->inviteLink());
    }

    public function test_invite_link_prefills_the_code_and_names_the_inviter(): void
    {
        $inviter = User::factory()->create(['name' => 'Asha Verma', 'referral_code' => 'ASHA1234']);

        $this->get(route('register', ['ref' => 'asha1234']))
            ->assertOk()
            ->assertSee('value="ASHA1234"', false)
            ->assertSee('Invited by')
            ->assertSee($inviter->name);
    }

    public function test_registering_with_an_invite_code_links_the_accounts_and_pays_the_inviter_ten_coins(): void
    {
        $inviter = User::factory()->withBalance(50)->create(['referral_code' => 'ASHA1234']);

        $this->post(route('register.store'), $this->validPayload(['referral_code' => ' asha1234 ']))
            ->assertRedirect(route('jhindi-mindi'));

        $newPlayer = User::firstWhere('email', 'rahul@example.com');
        $this->assertTrue($newPlayer->referrer->is($inviter));
        $this->assertSame(20, $newPlayer->balance);
        $this->assertSame(60, $inviter->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $inviter->id,
            'type' => WalletTransactionType::ReferralBonus,
            'amount' => 10,
            'balance_after' => 60,
            'reference_type' => $newPlayer->getMorphClass(),
            'reference_id' => $newPlayer->id,
        ]);
    }

    public function test_registering_without_an_invite_code_pays_no_invite_bonus(): void
    {
        $this->post(route('register.store'), $this->validPayload())->assertRedirect(route('jhindi-mindi'));

        $this->assertNull(User::firstWhere('email', 'rahul@example.com')->referred_by);
        $this->assertDatabaseMissing('wallet_transactions', ['type' => WalletTransactionType::ReferralBonus]);
    }

    public function test_unknown_or_bot_invite_codes_are_rejected(): void
    {
        User::factory()->bot()->create(['referral_code' => 'BOTCODE1']);

        foreach (['NOPE0000', 'BOTCODE1'] as $inviteCode) {
            $this->post(route('register.store'), $this->validPayload(['referral_code' => $inviteCode]))
                ->assertSessionHasErrors(['referral_code' => 'This invite code is not valid. Check it or leave it empty.']);
        }

        $this->assertDatabaseMissing('users', ['email' => 'rahul@example.com']);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_approving_an_invited_players_first_deposit_pays_the_inviter_twenty_percent(): void
    {
        $admin = User::factory()->admin()->create();
        $inviter = User::factory()->create();
        $invitedPlayer = User::factory()->create(['referred_by' => $inviter->id]);
        $depositRequest = DepositRequest::factory()->for($invitedPlayer)->create(['amount' => 555]);

        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest))->assertRedirect();

        $this->assertSame(555, $invitedPlayer->fresh()->balance);
        $this->assertSame(111, $inviter->fresh()->balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $inviter->id,
            'type' => WalletTransactionType::ReferralBonus,
            'amount' => 111,
            'reference_type' => $depositRequest->getMorphClass(),
            'reference_id' => $depositRequest->id,
        ]);
    }

    public function test_later_deposits_of_an_invited_player_pay_the_inviter_nothing(): void
    {
        $admin = User::factory()->admin()->create();
        $inviter = User::factory()->create();
        $invitedPlayer = User::factory()->create(['referred_by' => $inviter->id]);
        DepositRequest::factory()->for($invitedPlayer)->approved()->create(['amount' => 500]);
        $secondDeposit = DepositRequest::factory()->for($invitedPlayer)->create(['amount' => 1000]);

        $this->actingAs($admin)->post(route('admin.deposits.approve', $secondDeposit))->assertRedirect();

        $this->assertSame(1000, $invitedPlayer->fresh()->balance);
        $this->assertSame(0, $inviter->fresh()->balance);
    }

    public function test_a_rejected_first_request_does_not_stop_the_bonus_on_the_first_approved_one(): void
    {
        $admin = User::factory()->admin()->create();
        $inviter = User::factory()->create();
        $invitedPlayer = User::factory()->create(['referred_by' => $inviter->id]);
        $rejectedDeposit = DepositRequest::factory()->for($invitedPlayer)->create(['amount' => 5000]);
        $approvedDeposit = DepositRequest::factory()->for($invitedPlayer)->create(['amount' => 200]);

        $this->actingAs($admin)->post(route('admin.deposits.reject', $rejectedDeposit));
        $this->actingAs($admin)->post(route('admin.deposits.approve', $approvedDeposit));

        $this->assertSame(40, $inviter->fresh()->balance);
    }

    public function test_deposits_of_players_who_were_not_invited_pay_no_bonus(): void
    {
        $admin = User::factory()->admin()->create();
        $depositRequest = DepositRequest::factory()->create(['amount' => 700]);

        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $this->assertDatabaseMissing('wallet_transactions', ['type' => WalletTransactionType::ReferralBonus]);
    }

    public function test_earn_money_page_shows_the_invite_link_earnings_and_invited_friends(): void
    {
        $inviter = User::factory()->create();
        $depositedFriend = User::factory()->create(['name' => 'Deposited Friend', 'referred_by' => $inviter->id]);
        User::factory()->create(['name' => 'New Friend', 'referred_by' => $inviter->id]);
        DepositRequest::factory()->for($depositedFriend)->approved()->create();
        $inviter->walletTransactions()->createMany([
            ['type' => WalletTransactionType::ReferralBonus, 'amount' => 10, 'balance_after' => 10],
            ['type' => WalletTransactionType::ReferralBonus, 'amount' => 40, 'balance_after' => 50],
            ['type' => WalletTransactionType::Win, 'amount' => 999, 'balance_after' => 1049],
        ]);

        $this->withoutVite()->actingAs($inviter)->get(route('earn-money'))
            ->assertOk()
            ->assertSee($inviter->inviteLink())
            ->assertSee($inviter->referral_code)
            ->assertSeeInOrder(['2', 'Friends joined', '₹50', 'Earned from invites'])
            ->assertSeeInOrder(['New Friend', 'Waiting for first deposit', 'Deposited Friend', 'Deposit bonus earned'])
            ->assertSee('no real money to earn or withdraw');
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rahul Kumar',
            'country_code' => '+91',
            'mobile' => '9876543210',
            'email' => 'rahul@example.com',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ], $overrides);
    }
}
