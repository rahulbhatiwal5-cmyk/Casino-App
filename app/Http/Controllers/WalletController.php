<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    private const RECENT_DEPOSITS = 5;

    private const TRANSACTIONS_PER_PAGE = 15;

    /**
     * Show the balance, the "add money" form and the wallet history.
     */
    public function show(Request $request): View
    {
        $player = $request->user();

        return view('wallet', [
            'player' => $player,
            'depositRequests' => $player->depositRequests()->latest('id')->limit(self::RECENT_DEPOSITS)->get(),
            'transactions' => $player->walletTransactions()->latest('id')->paginate(self::TRANSACTIONS_PER_PAGE),
            'minDeposit' => config('game.min_deposit'),
            'maxDeposit' => config('game.max_deposit'),
        ]);
    }
}
