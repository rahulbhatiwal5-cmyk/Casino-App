<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Enums\WalletTransactionType;
use App\Models\GameSetting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EarnMoneyController extends Controller
{
    private const INVITED_PLAYERS_SHOWN = 20;

    private const REWARDS_SHOWN = 20;

    /**
     * Show the player's invite link, the rewards waiting to be claimed, what they have earned and the friends who joined.
     */
    public function __invoke(Request $request): View
    {
        $player = $request->user();
        $settings = GameSetting::current();
        $unclaimedRewards = $player->referralRewards()->unclaimed();

        return view('earn-money', [
            'player' => $player,
            'inviteLink' => $player->inviteLink(),
            'signupBonus' => $settings->referral_signup_bonus,
            'firstDepositPercent' => $settings->referral_deposit_percent,
            'unclaimedAmount' => (int) (clone $unclaimedRewards)->sum('amount'),
            'unclaimedCount' => $unclaimedRewards->count(),
            'invitedCount' => $player->referredPlayers()->count(),
            'totalEarned' => (int) $player->walletTransactions()->where('type', WalletTransactionType::ReferralBonus)->sum('amount'),
            'rewards' => $player->referralRewards()->latest('id')->limit(self::REWARDS_SHOWN)->get(),
            'invitedPlayers' => $player->referredPlayers()
                ->withExists(['depositRequests as has_approved_deposit' => fn ($depositRequests) => $depositRequests->where('status', DepositStatus::Approved)])
                ->latest('id')
                ->limit(self::INVITED_PLAYERS_SHOWN)
                ->get(),
        ]);
    }
}
