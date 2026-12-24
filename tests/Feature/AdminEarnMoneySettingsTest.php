<?php

namespace Tests\Feature;

use App\Game\ReferralRewards;
use App\Models\DepositRequest;
use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEarnMoneySettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_open_or_change_the_invite_rewards(): void
    {
        $player = User::factory()->create();

        $this->actingAs($player)->get(route('admin.earn-money.edit'))->assertForbidden();
        $this->actingAs($player)->put(route('admin.earn-money.update'), $this->rewards(500, 50))->assertForbidden();

        $this->assertSame(10, GameSetting::current()->referral_signup_bonus);
        $this->assertSame(20, GameSetting::current()->referral_deposit_percent);
    }

    public function test_admin_page_shows_the_current_rewards(): void
    {
        GameSetting::current()->update($this->rewards(75, 35));

        $this->withoutVite()->actingAs(User::factory()->admin()->create())->get(route('admin.earn-money.edit'))
            ->assertOk()
            ->assertSee('name="referral_signup_bonus" value="75"', false)
            ->assertSee('name="referral_deposit_percent" value="35"', false)
            ->assertSee('<span data-deposit-example>350</span>', false);
    }

    public function test_rewards_must_be_whole_numbers_within_range(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([[-1, -1], ['abc', 'abc'], [1.5, 1.5], [10001, 101], [null, null]] as [$signupBonus, $depositPercent]) {
            $this->actingAs($admin)->put(route('admin.earn-money.update'), $this->rewards($signupBonus, $depositPercent))
                ->assertSessionHasErrors(['referral_signup_bonus', 'referral_deposit_percent']);
        }

        $this->assertSame(10, GameSetting::current()->referral_signup_bonus);
        $this->assertSame(20, GameSetting::current()->referral_deposit_percent);
    }

    public function test_new_rewards_are_shown_to_players_and_used_for_the_next_sign_up_and_first_deposit(): void
    {
        $admin = User::factory()->admin()->create();
        $inviter = User::factory()->create();
        $friend = User::factory()->create(['referred_by' => $inviter->id]);
        $depositRequest = DepositRequest::factory()->for($friend)->create(['amount' => 1000]);

        $this->actingAs($admin)
            ->from(route('admin.earn-money.edit'))
            ->put(route('admin.earn-money.update'), $this->rewards(75, 35))
            ->assertRedirect(route('admin.earn-money.edit'))
            ->assertSessionHas('status', 'Earn Money saved: ₹75 per registration and 35% of the first deposit. It applies from now on.');

        app(ReferralRewards::class)->rewardSignup($friend);
        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $this->assertSame([75, 350], $inviter->referralRewards()->orderBy('id')->pluck('amount')->all());
        $this->withoutVite()->actingAs($inviter)->get(route('earn-money'))->assertSeeInOrder(['₹75', 'for every friend who registers', '35%', 'first deposit, once approved']);
        $this->actingAs($inviter)->get(route('help'))->assertSee('You earn ₹75 when a friend registers with it and 35% of their first deposit');
    }

    public function test_zero_turns_both_rewards_off_and_hides_them_from_players(): void
    {
        GameSetting::current()->update($this->rewards(0, 0));
        $inviter = User::factory()->create();
        $friend = User::factory()->create(['referred_by' => $inviter->id]);
        $depositRequest = DepositRequest::factory()->for($friend)->create(['amount' => 1000]);

        app(ReferralRewards::class)->rewardSignup($friend);
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.deposits.approve', $depositRequest));

        $this->assertDatabaseCount('referral_rewards', 0);
        $this->withoutVite()->actingAs($inviter)->get(route('earn-money'))
            ->assertOk()
            ->assertSee('Invite rewards are off right now.')
            ->assertDontSee('for every friend who registers')
            ->assertDontSee('first deposit, once approved')
            ->assertDontSee('Deposit bonus earned');
        $this->actingAs($inviter)->get(route('help'))->assertSee('Invite rewards are off right now.');
    }

    /**
     * @return array{referral_signup_bonus: mixed, referral_deposit_percent: mixed}
     */
    private function rewards(mixed $signupBonus, mixed $depositPercent): array
    {
        return ['referral_signup_bonus' => $signupBonus, 'referral_deposit_percent' => $depositPercent];
    }
}
