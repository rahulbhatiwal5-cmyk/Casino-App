<?php

namespace App\Http\Controllers;

use App\Enums\Symbol;
use App\Game\RoundManager;
use App\Models\Bet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Everyone (real players and bots) who bet on one symbol in the running round, biggest bet first.
 */
class SymbolBettorsController extends Controller
{
    public function __invoke(Request $request, Symbol $symbol, RoundManager $roundManager): JsonResponse
    {
        $round = $roundManager->current();

        $bettors = Bet::query()
            ->whereBelongsTo($round)
            ->where('symbol', $symbol)
            ->selectRaw('user_id, SUM(amount) as total_amount, MIN(id) as first_bet_id')
            ->groupBy('user_id')
            ->orderByDesc('total_amount')
            ->orderBy('first_bet_id')
            ->with('user:id,name')
            ->get();

        return response()->json([
            'round_id' => $round->id,
            'symbol' => $symbol->value,
            'bettors' => $bettors->map(fn (Bet $bet): array => [
                'name' => $bet->user->name,
                'amount' => (int) $bet->total_amount,
                'is_you' => $bet->user_id === $request->user()?->id,
            ])->all(),
        ]);
    }
}
