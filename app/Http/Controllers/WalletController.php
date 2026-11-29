<?php

namespace App\Http\Controllers;

use App\Enums\WithdrawalStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    private const RECENT_REQUESTS = 5;

    private const TRANSACTIONS_PER_PAGE = 15;

    /**
     * Show the balance, the "add money" and "withdraw" forms and the wallet history.
     */
    public function show(Request $request): View
    {
        $player = $request->user();

        return view('wallet', [
            'player' => $player,
            'activeTab' => $request->query('tab') === 'withdraw' ? 'withdraw' : 'add',
            'depositRequests' => $player->depositRequests()->latest('id')->limit(self::RECENT_REQUESTS)->get(),
            'withdrawalRequests' => $player->withdrawalRequests()->latest('id')->limit(self::RECENT_REQUESTS)->get(),
            'pendingWithdrawal' => $player->withdrawalRequests()->where('status', WithdrawalStatus::Pending)->latest('id')->first(),
            'transactions' => $player->walletTransactions()->latest('id')->paginate(self::TRANSACTIONS_PER_PAGE)->withQueryString(),
            'minDeposit' => config('game.min_deposit'),
            'maxDeposit' => config('game.max_deposit'),
            'minWithdrawal' => config('game.min_withdrawal'),
            'maxWithdrawal' => config('game.max_withdrawal'),
        ]);
    }
}
