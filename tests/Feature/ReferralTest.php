<?php

namespace Tests\Feature;

use App\Enums\ReferralRewardReason;
use App\Enums\WalletTransactionType;
use App\Models\DepositRequest;
use App\Models\ReferralReward;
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

    public function test_registering_with_an_invite_code_links_the_accounts_and_gives_the_inviter_a_ten_coin_reward_to_claim(): void
    {
        $inviter = User::factory()->withBalance(50)->create(['referral_code' => 'ASHA1234']);

        $this->post(route('register.store'), $this->validPayload(['referral_code' => ' asha1234 ']))
            ->assertRedirect(route('jhindi-mindi'));

        $newPlayer = User::firstWhere('email', 'rahul@example.com');
        $this->assertTrue($newPlayer->referrer->is($inviter));
        $this->assertSame(20, $newPlayer->balance);
        $this->assertSame(50, $inviter->fresh()->balance);
        $this->assertDatabaseHas('referral_rewards', [
            'user_id' => $inviter->id,
            'invited_player_id' => $newPlayer->id,
            'reason' => ReferralRewardReason::Signup,
            'amount' => 10,
            'claimed_at' => null,
        ]);
        $this->assertDatabaseMissing('wallet_transactions', ['type' => WalletTransactionType::ReferralBonus]);
    }

    public function test_registering_without_an_invite_code_pays_no_invite_bonus(): void
    {
        $this->post(route('register.store'), $this->validPayload())->assertRedirect(route('jhindi-mindi'));

        $this->assertNull(User::firstWhere('email', 'rahul@example.com')->referred_by);
        $this->assertDatabaseCount('referral_rewards', 0);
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
        $this->assertDatabaseCount('referral_rewards', 0);
    }

    public function test_approving_an_invited_players_first_deposit_gives_the_inviter_twenty_percent_to_claim(): void
    {
        $admin = User::factory()->admin()->create();
        $inviter = User::factory()->create();
        $invitedPlayer = User::factory()->create(['referred_by' => $inviter->id]);
        $depositRequest = DepositRequest::factory()->for($invitedPlayer)->create(['amount' => 555]);

        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest))->assertRedirect();

        $this->assertSame(555, $invitedPlayer->fresh()->balance);
        $this->assertSame(0, $inviter->fresh()->balance);
        $this->assertDatabaseHas('referral_rewards', [
            'user_id' => $inviter->id,
            'invited_player_id' => $invitedPlayer->id,
            'reason' => ReferralRewardReason::FirstDeposit,
            'amount' => 111,
            'claimed_at' => null,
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
        $this->assertDatabaseCount('referral_rewards', 0);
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

        $this->assertSame(40, $inviter->referralRewards()->sole()->amount);
    }

    public function test_deposits_of_players_who_were_not_invited_pay_no_bonus(): void
    {
        $admin = User::factory()->admin()->create();
        $depositRequest = DepositRequest::factory()->create(['amount' => 700]);

        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $this->assertDatabaseCount('referral_rewards', 0);
    }

    public function test_earn_money_page_shows_the_invite_link_rewards_to_claim_and_invited_friends(): void
    {
        $inviter = User::factory()->create();
        $depositedFriend = User::factory()->create(['name' => 'Deposited Friend', 'referred_by' => $inviter->id]);
        User::factory()->create(['name' => 'New Friend', 'referred_by' => $inviter->id]);
        DepositRequest::factory()->for($depositedFriend)->approved()->create();
        ReferralReward::factory()->for($inviter)->claimed()->create(['description' => 'Old Friend joined with your invite link']);
        ReferralReward::factory()->for($inviter)->firstDeposit()->create(['amount' => 40, 'description' => "20% of Deposited Friend's first deposit of ₹200"]);
        ReferralReward::factory()->for($inviter)->create(['amount' => 10, 'description' => 'New Friend joined with your invite link']);
        $inviter->walletTransactions()->createMany([
            ['type' => WalletTransactionType::ReferralBonus, 'amount' => 10, 'balance_after' => 10],
            ['type' => WalletTransactionType::Win, 'amount' => 999, 'balance_after' => 1009],
        ]);

        $this->withoutVite()->actingAs($inviter)->get(route('earn-money'))
            ->assertOk()
            ->assertSeeInOrder(['Rewards to claim', '₹50', '2 rewards waiting', 'Claim ₹50'])
            ->assertSee($inviter->inviteLink())
            ->assertSee($inviter->referral_code)
            ->assertSeeInOrder(['2', 'Friends joined', '₹10', 'Claimed to wallet'])
            ->assertSeeInOrder([
                'Friend joined', 'New Friend joined with your invite link', 'Ready to claim',
                'First deposit bonus', 'Deposited Friend&#039;s first deposit', 'Ready to claim',
                'Friend joined', 'Old Friend joined with your invite link', 'Claimed',
            ], false)
            ->assertSeeInOrder(['New Friend', 'Waiting for first deposit', 'Deposited Friend', 'Deposit bonus earned'])
            ->assertSee('no real money to earn or withdraw');
    }

    public function test_earn_money_page_disables_the_claim_button_when_nothing_is_waiting(): void
    {
        $player = User::factory()->create();
        ReferralReward::factory()->for($player)->claimed()->create();

        $this->withoutVite()->actingAs($player)->get(route('earn-money'))
            ->assertOk()
            ->assertSeeInOrder(['Rewards to claim', '₹0'])
            ->assertSee('Nothing to claim yet');
    }

    public function test_claiming_moves_every_waiting_reward_into_the_wallet(): void
    {
        $inviter = User::factory()->withBalance(5)->create();
        $signupReward = ReferralReward::factory()->for($inviter)->create(['amount' => 10]);
        $depositReward = ReferralReward::factory()->for($inviter)->firstDeposit()->create(['amount' => 40]);
        ReferralReward::factory()->for($inviter)->claimed()->create(['amount' => 999]);

        $this->actingAs($inviter)->post(route('earn-money.claim'))
            ->assertRedirect(route('earn-money'))
            ->assertSessionHas('status', '₹50 added to your wallet. Keep inviting to earn more!');

        $this->assertSame(55, $inviter->fresh()->balance);
        $this->assertTrue($signupReward->fresh()->isClaimed());
        $this->assertTrue($depositReward->fresh()->isClaimed());
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $inviter->id,
            'type' => WalletTransactionType::ReferralBonus,
            'amount' => 10,
            'balance_after' => 15,
            'reference_type' => $signupReward->getMorphClass(),
            'reference_id' => $signupReward->id,
            'description' => $signupReward->description,
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $inviter->id,
            'amount' => 40,
            'balance_after' => 55,
            'reference_id' => $depositReward->id,
        ]);
    }

    public function test_claiming_twice_pays_each_reward_only_once(): void
    {
        $inviter = User::factory()->create();
        ReferralReward::factory()->for($inviter)->create(['amount' => 10]);

        $this->actingAs($inviter)->post(route('earn-money.claim'));
        $this->actingAs($inviter)->post(route('earn-money.claim'))
            ->assertSessionHas('status', 'There are no rewards to claim right now.');

        $this->assertSame(10, $inviter->fresh()->balance);
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    public function test_claiming_never_touches_another_players_rewards(): void
    {
        $player = User::factory()->create();
        $otherReward = ReferralReward::factory()->create(['amount' => 10]);

        $this->actingAs($player)->post(route('earn-money.claim'));

        $this->assertSame(0, $player->fresh()->balance);
        $this->assertSame(0, $otherReward->user->fresh()->balance);
        $this->assertFalse($otherReward->fresh()->isClaimed());
    }

    public function test_guests_cannot_claim_rewards(): void
    {
        $this->post(route('earn-money.claim'))->assertRedirect(route('login'));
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
