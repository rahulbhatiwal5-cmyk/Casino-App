<?php

namespace App\Http\Controllers;

use App\Enums\RoundStatus;
use App\Enums\Symbol;
use App\Game\RoundManager;
use App\Models\Bet;
use App\Models\Round;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The live game snapshot the game page polls every second.
 */
class GameStateController extends Controller
{
    private const HISTORY_SIZE = 5;

    public function __invoke(Request $request, RoundManager $roundManager): JsonResponse
    {
        $round = $roundManager->sync();

        return response()->json([
            'server_time' => now()->getTimestampMs(),
            'round' => $this->presentRound($round),
            'totals' => $this->symbolTotals($round),
            'live_players' => Bet::query()->whereBelongsTo($round)->distinct()->count('user_id'),
            'history' => $this->recentResults(),
            'player' => $request->user() ? $this->presentPlayer($request->user(), $round) : null,
        ]);
    }

    /**
     * @return array{id: int, starts_at: int, betting_closes_at: int, result_at: int, ends_at: int, dice: list<string>|null, result_set_by_admin: bool}
     */
    private function presentRound(Round $round): array
    {
        return [
            'id' => $round->id,
            'starts_at' => $round->starts_at->getTimestampMs(),
            'betting_closes_at' => $round->betting_closes_at->getTimestampMs(),
            'result_at' => $round->result_at->getTimestampMs(),
            'ends_at' => $round->ends_at->getTimestampMs(),
            'dice' => $round->dice?->map(fn (Symbol $face): string => $face->value)->values()->all(),
            'result_set_by_admin' => $round->hasResultSetByAdmin(),
        ];
    }

    /**
     * Players (real and bot together) and total stake on every symbol this round.
     *
     * @return array<string, array{players: int, amount: int}>
     */
    private function symbolTotals(Round $round): array
    {
        $totals = Bet::query()
            ->whereBelongsTo($round)
            ->groupBy('symbol')
            ->selectRaw('symbol, COUNT(DISTINCT user_id) as players, SUM(amount) as amount')
            ->get()
            ->keyBy(fn (Bet $row): string => $row->symbol->value);

        return collect(Symbol::cases())
            ->mapWithKeys(fn (Symbol $symbol): array => [$symbol->value => [
                'players' => (int) ($totals[$symbol->value]->players ?? 0),
                'amount' => (int) ($totals[$symbol->value]->amount ?? 0),
            ]])
            ->all();
    }

    /**
     * @return list<array{round_id: int, dice: list<string>, set_by_admin: bool}>
     */
    private function recentResults(): array
    {
        return Round::query()
            ->where('status', RoundStatus::Settled)
            ->where('result_at', '<=', now())
            ->latest('id')
            ->limit(self::HISTORY_SIZE)
            ->get(['id', 'status', 'dice', 'admin_dice'])
            ->map(fn (Round $round): array => [
                'round_id' => $round->id,
                'dice' => $round->dice->map(fn (Symbol $face): string => $face->value)->values()->all(),
                'set_by_admin' => $round->hasResultSetByAdmin(),
            ])
            ->all();
    }

    /**
     * @return array{balance: int, wagering_remaining: int, bets: list<array{symbol: string, amount: int, payout: int|null}>}
     */
    private function presentPlayer(User $player, Round $round): array
    {
        /* Re-read the balance: sync() above may have just paid this player's winnings. */
        $player->refresh();

        return [
            'balance' => $player->balance,
            'wagering_remaining' => $player->wagering_remaining,
            'bets' => $round->bets()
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
