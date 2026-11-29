<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Show the player's account details and betting totals.
     */
    public function __invoke(Request $request): View
    {
        $player = $request->user();

        return view('profile', [
            'player' => $player,
            'betsCount' => $player->bets()->count(),
            'totalStaked' => (int) $player->bets()->sum('amount'),
            /* Only rounds whose result is already on screen, so the page never reveals a result early. */
            'totalWon' => (int) $player->bets()->whereRelation('round', 'result_at', '<=', now())->sum('payout'),
        ]);
    }
}
