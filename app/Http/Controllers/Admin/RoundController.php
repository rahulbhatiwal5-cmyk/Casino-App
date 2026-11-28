<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Round;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class RoundController extends Controller
{
    private const PER_PAGE = 30;

    /**
     * Recent rounds with their dice and money in / out, split between real players and bots.
     */
    public function index(): View
    {
        $byPlayers = fn (Builder $bets) => $bets->whereRelation('user', 'is_bot', false);
        $byBots = fn (Builder $bets) => $bets->whereRelation('user', 'is_bot', true);

        return view('admin.rounds', [
            'rounds' => Round::query()
                ->withSum(['bets as player_stake' => $byPlayers], 'amount')
                ->withSum(['bets as player_payout' => $byPlayers], 'payout')
                ->withSum(['bets as bot_stake' => $byBots], 'amount')
                ->withSum(['bets as bot_payout' => $byBots], 'payout')
                ->withCount(['bets as player_bet_count' => $byPlayers])
                ->withCount(['bets as bot_bet_count' => $byBots])
                ->latest('id')
                ->paginate(self::PER_PAGE),
        ]);
    }
}
