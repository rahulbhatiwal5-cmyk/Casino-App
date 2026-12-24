<?php

namespace App\Game;

use App\Enums\DepositStatus;
use App\Enums\ReferralRewardReason;
use App\Models\DepositRequest;
use App\Models\GameSetting;
use App\Models\User;

/**
 * Records invite rewards (in demo coins) for the player whose invite link a new account signed up with.
 *
 * The admin sets how much each reward is worth on the admin Earn Money page (0 turns it off).
 * Nothing is paid straight away: each reward waits on the Earn Money page until the inviter
 * claims it, see ClaimReferralRewards.
 */
class ReferralRewards
{
    /**
     * Record the flat sign-up reward for a friend who just registered.
     */
    public function rewardSignup(User $newPlayer): void
    {
        $referrer = $newPlayer->referrer;
        $signupBonus = GameSetting::current()->referral_signup_bonus;

        if ($referrer === null || $signupBonus <= 0) {
            return;
        }

        $referrer->referralRewards()->create([
            'invited_player_id' => $newPlayer->getKey(),
            'reason' => ReferralRewardReason::Signup,
            'amount' => $signupBonus,
            'description' => "{$newPlayer->name} joined with your invite link",
        ]);
    }

    /**
     * Record a share of the friend's deposit, but only for that friend's first approved deposit.
     *
     * Must run inside the transaction that approves the deposit, after its status was set to approved.
     */
    public function rewardFirstDeposit(DepositRequest $approvedDeposit): void
    {
        /* Lock the depositor so two of their deposits approved at once can't both count as the first. */
        $depositor = User::query()->whereKey($approvedDeposit->user_id)->lockForUpdate()->firstOrFail();
        $referrer = $depositor->referrer;

        if ($referrer === null) {
            return;
        }

        $isFirstApprovedDeposit = ! $depositor->depositRequests()
            ->where('status', DepositStatus::Approved)
            ->whereKeyNot($approvedDeposit->getKey())
            ->exists();
        $settings = GameSetting::current();
        $depositBonus = $settings->referralDepositBonusFor($approvedDeposit->amount);

        if (! $isFirstApprovedDeposit || $depositBonus <= 0) {
            return;
        }

        $referrer->referralRewards()->create([
            'invited_player_id' => $depositor->getKey(),
            'reason' => ReferralRewardReason::FirstDeposit,
            'amount' => $depositBonus,
            'description' => "{$settings->referral_deposit_percent}% of {$depositor->name}'s first deposit of ₹".number_format($approvedDeposit->amount),
        ]);
    }
}
