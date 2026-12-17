<?php

namespace App\Http\Controllers;

use App\Game\GameSnapshot;
use App\Game\OnlinePresence;
use App\Models\Bet;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The live game snapshot the game page polls every second.
 *
 * The part every player shares comes from the cache (see GameSnapshot); only the signed-in
 * player's own balance and bets are read from MySQL per request. Each poll also marks its sender
 * as online for the admin dashboard (see OnlinePresence).
 */
class GameStateController extends Controller
{
    public function __invoke(Request $request, GameSnapshot $gameSnapshot, OnlinePresence $onlinePresence): JsonResponse
    {
        $onlinePresence->record($request);

        $snapshot = $gameSnapshot->current();

        return response()->json([
            /* Never cached: the page syncs its clock to this, so it must be this request's time. */
            'server_time' => now()->getTimestampMs(),
            ...$snapshot,
            'player' => $request->user() ? $this->presentPlayer($request->user(), $snapshot['round']['id']) : null,
        ]);
    }

    /**
     * @return array{balance: int, wagering_remaining: int, bets: list<array{symbol: string, amount: int, payout: int|null}>}
     */
    private function presentPlayer(User $player, int $roundId): array
    {
        /* Re-read the balance: rebuilding the snapshot above may have just paid this player's winnings. */
        $player->refresh();

        return [
            'balance' => $player->balance,
            'wagering_remaining' => $player->wagering_remaining,
            'bets' => Bet::query()
                ->where('round_id', $roundId)
                ->whereBelongsTo($player)
                ->orderBy('id')
                ->get()
                ->map(fn (Bet $bet): array => [
                    'symbol' => $bet->symbol->value,
                    'amount' => $bet->amount,
                    'payout' => $bet->payout,
                ])
                ->all(),
        ];
    }
}
