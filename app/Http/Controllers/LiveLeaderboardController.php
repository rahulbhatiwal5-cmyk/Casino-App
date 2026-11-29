<?php

namespace App\Http\Controllers;

use App\Game\RoundManager;
use App\Models\Bet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Everyone (real players and bots) playing the running round, biggest total bet first,
 * with each of their bets: the symbol it is on and how much.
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

        $betsByPlayer = Bet::query()
            ->whereBelongsTo($round)
            ->whereIn('user_id', $players->pluck('user_id'))
            ->orderBy('id')
            ->get(['user_id', 'symbol', 'amount'])
            ->groupBy('user_id');

        return response()->json([
            'round_id' => $round->id,
            'players_count' => Bet::query()->whereBelongsTo($round)->distinct()->count('user_id'),
            'players' => $players->map(fn (Bet $playerTotal): array => [
                'name' => $playerTotal->user->name,
                'amount' => (int) $playerTotal->total_amount,
                'bets' => $betsByPlayer->get($playerTotal->user_id)
                    ->map(fn (Bet $bet): array => ['symbol' => $bet->symbol->value, 'amount' => $bet->amount])
                    ->values()
                    ->all(),
                'is_you' => $playerTotal->user_id === $request->user()?->id,
            ])->all(),
        ]);
    }
}
