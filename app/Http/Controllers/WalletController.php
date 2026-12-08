<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WalletController extends Controller
{
    private const ITEMS_PER_PAGE = 15;

    /**
     * The history tabs the player can pick from, keyed by the "history" query value.
     *
     * @var array<string, string>
     */
    private const HISTORY_TABS = [
        'all' => 'All',
        'deposits' => 'Add Money',
        'withdrawals' => 'Withdraw',
        'bets' => 'Bets',
    ];

    /**
     * Show the balance with the "add money" and "withdraw" buttons, then the history tab the player picked.
     */
    public function show(Request $request): View
    {
        $player = $request->user();
        $requestedHistory = $request->query('history');
        $selectedHistory = is_string($requestedHistory) && array_key_exists($requestedHistory, self::HISTORY_TABS) ? $requestedHistory : 'all';

        return view('wallet', [
            'player' => $player,
            'historyTabs' => self::HISTORY_TABS,
            'selectedHistory' => $selectedHistory,
            'historyItems' => $this->historyItems($request, $selectedHistory),
        ]);
    }

    /**
     * Load one page of the picked history, newest first.
     */
    private function historyItems(Request $request, string $selectedHistory): LengthAwarePaginator
    {
        $player = $request->user();

        $query = match ($selectedHistory) {
            'deposits' => $player->depositRequests(),
            'withdrawals' => $player->withdrawalRequests(),
            'bets' => $player->bets()->with('round'),
            default => $player->walletTransactions(),
        };

        return $query->latest('id')->paginate(self::ITEMS_PER_PAGE)->withQueryString();
    }
}
