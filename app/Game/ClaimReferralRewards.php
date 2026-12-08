<?php

namespace App\Game;

use App\Enums\WalletTransactionType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Moves a player's unclaimed invite rewards into their wallet.
 */
class ClaimReferralRewards
{
    public function __construct(private Wallet $wallet) {}

    /**
     * Claim every reward still waiting and return the coins credited (0 when there was nothing to claim).
     *
     * The rewards are locked first, so two claims sent at once can never pay the same reward twice.
     */
    public function handle(User $player): int
    {
        return DB::transaction(function () use ($player): int {
            $unclaimedRewards = $player->referralRewards()->unclaimed()->orderBy('id')->lockForUpdate()->get();

            foreach ($unclaimedRewards as $reward) {
                $reward->update(['claimed_at' => now()]);

                $this->wallet->credit($player, $reward->amount, WalletTransactionType::ReferralBonus, $reward, $reward->description);
            }

            return (int) $unclaimedRewards->sum('amount');
        });
    }
}
