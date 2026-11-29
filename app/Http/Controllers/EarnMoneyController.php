<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Enums\WalletTransactionType;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EarnMoneyController extends Controller
{
    private const INVITED_PLAYERS_SHOWN = 20;

    /**
     * Show the player's invite link, what they have earned from it and the friends who joined.
     */
    public function __invoke(Request $request): View
    {
        $player = $request->user();

        return view('earn-money', [
            'player' => $player,
            'inviteLink' => $player->inviteLink(),
            'signupBonus' => (int) config('game.referral.signup_bonus'),
            'firstDepositPercent' => (int) config('game.referral.first_deposit_percent'),
            'invitedCount' => $player->referredPlayers()->count(),
            'totalEarned' => (int) $player->walletTransactions()->where('type', WalletTransactionType::ReferralBonus)->sum('amount'),
            'invitedPlayers' => $player->referredPlayers()
                ->withExists(['depositRequests as has_approved_deposit' => fn ($depositRequests) => $depositRequests->where('status', DepositStatus::Approved)])
                ->latest('id')
                ->limit(self::INVITED_PLAYERS_SHOWN)
                ->get(),
        ]);
    }
}
