<?php

namespace App\Http\Controllers;

use App\Game\RoundManager;
use App\Models\Bet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Everyone (real players and bots) playing the running round, biggest total bet first.
 */
class LiveLeaderboardController extends Controller
{
    private const LEADERBOARD_SIZE = 50;

    public function __invoke(Request $request, RoundManager $roundManager): JsonResponse
    {
        $round = $roundManager->current();

        $players = Bet::query()
            ->whereBelongsTo($round)
            ->selectRaw('user_id, SUM(amount) as total_amount, COUNT(*) as bets_count, MIN(id) as first_bet_id')
            ->groupBy('user_id')
            ->orderByDesc('total_amount')
            ->orderBy('first_bet_id')
            ->limit(self::LEADERBOARD_SIZE)
            ->with('user:id,name')
            ->get();

        return response()->json([
            'round_id' => $round->id,
            'players_count' => Bet::query()->whereBelongsTo($round)->distinct()->count('user_id'),
            'players' => $players->map(fn (Bet $bet): array => [
                'name' => $bet->user->name,
                'amount' => (int) $bet->total_amount,
                'bets' => (int) $bet->bets_count,
                'is_you' => $bet->user_id === $request->user()?->id,
            ])->all(),
        ]);
    }
}
