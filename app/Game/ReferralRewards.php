<?php

namespace App\Game;

use App\Enums\DepositStatus;
use App\Enums\WalletTransactionType;
use App\Models\DepositRequest;
use App\Models\User;

/**
 * Pays invite bonuses (in demo coins) to the player whose invite link a new account signed up with.
 */
class ReferralRewards
{
    public function __construct(private Wallet $wallet) {}

    /**
     * Credit the inviter the flat sign-up bonus for a friend who just registered.
     */
    public function rewardSignup(User $newPlayer): void
    {
        $referrer = $newPlayer->referrer;
        $signupBonus = (int) config('game.referral.signup_bonus');

        if ($referrer === null || $signupBonus <= 0) {
            return;
        }

        $this->wallet->credit(
            $referrer,
            $signupBonus,
            WalletTransactionType::ReferralBonus,
            $newPlayer,
            "{$newPlayer->name} joined with your invite link",
        );
    }

    /**
     * Credit the inviter a share of the friend's deposit, but only for that friend's first approved deposit.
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
        $bonusPercent = (int) config('game.referral.first_deposit_percent');
        $depositBonus = intdiv($approvedDeposit->amount * $bonusPercent, 100);

        if (! $isFirstApprovedDeposit || $depositBonus <= 0) {
            return;
        }

        $this->wallet->credit(
            $referrer,
            $depositBonus,
            WalletTransactionType::ReferralBonus,
            $approvedDeposit,
            "{$bonusPercent}% of {$depositor->name}'s first deposit of ₹".number_format($approvedDeposit->amount),
        );
    }
}
