<?php

namespace App\Game;

use App\Enums\RoundStatus;
use App\Enums\Symbol;
use App\Models\Bet;
use App\Models\Round;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * The part of the live game state that is the same for every player: the running round, the
 * totals on each symbol, how many people are playing and the latest results.
 *
 * It is kept in the cache (Redis) so the game page's every-second poll doesn't rebuild it from
 * MySQL for each player. The game:run loop refreshes it on every tick; when the loop isn't
 * running, the first poll after it expires rebuilds it. It never stays cached past the round's
 * next change (dice roll, result, round end), so a rebuild is never late for one.
 */
class GameSnapshot
{
    public const CACHE_KEY = 'game:snapshot';

    /** Longer than one game loop tick (0.5s), so the snapshot doesn't expire while the loop runs. */
    private const TTL_SECONDS = 2;

    private const HISTORY_SIZE = 5;

    public function __construct(private RoundManager $roundManager) {}

    /**
     * The cached snapshot, rebuilt from MySQL only when it has expired.
     *
     * @return array{round: array{id: int, starts_at: int, betting_closes_at: int, result_at: int, ends_at: int, dice: list<string>|null, result_set_by_admin: bool}, totals: array<string, array{players: int, amount: int}>, live_players: int, history: list<array{round_id: int, dice: list<string>, set_by_admin: bool}>}
     */
    public function current(): array
    {
        return Cache::get(self::CACHE_KEY) ?? $this->refresh();
    }

    /**
     * Rebuild the snapshot from MySQL and store it in the cache.
     *
     * @return array{round: array{id: int, starts_at: int, betting_closes_at: int, result_at: int, ends_at: int, dice: list<string>|null, result_set_by_admin: bool}, totals: array<string, array{players: int, amount: int}>, live_players: int, history: list<array{round_id: int, dice: list<string>, set_by_admin: bool}>}
     */
    public function refresh(): array
    {
        $round = $this->roundManager->sync();

        $snapshot = [
            'round' => $this->presentRound($round),
            'totals' => $this->symbolTotals($round),
            'live_players' => Bet::query()->whereBelongsTo($round)->distinct()->count('user_id'),
            'history' => $this->recentResults(),
        ];

        Cache::put(self::CACHE_KEY, $snapshot, $this->expiresAt($round));

        return $snapshot;
    }

    /**
     * TTL_SECONDS from now, or the round's next change if that comes sooner.
     */
    private function expiresAt(Round $round): CarbonInterface
    {
        return collect([$round->rolls_at, $round->result_at, $round->ends_at])
            ->filter(fn (CarbonInterface $moment): bool => $moment->isFuture())
            ->push(now()->addSeconds(self::TTL_SECONDS))
            ->min();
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
            ->get(['id', 'status', 'dice', 'admin_dice', 'house_mode_result'])
            ->map(fn (Round $round): array => [
                'round_id' => $round->id,
                'dice' => $round->dice->map(fn (Symbol $face): string => $face->value)->values()->all(),
                'set_by_admin' => $round->hasResultSetByAdmin(),
            ])
            ->all();
    }
}
