<?php

namespace App\Game\Modes;

use App\Models\Bet;
use App\Models\GameMode;
use Illuminate\Support\Collection;

/**
 * New player win: a real player who has played fewer than "winning_rounds" rounds before this one
 * counts as new, and the dice land so that as many new players as possible get back more than they
 * staked. Players who bet on different symbols can't always all win (there are only three dice).
 * With no new player in the round every outcome is kept.
 */
class NewPlayerWinStrategy implements ResultModeStrategy
{
    public const DEFAULT_WINNING_ROUNDS = 3;

    public const MAX_WINNING_ROUNDS = 20;

    public function narrow(Collection $outcomes, RoundStakes $stakes, GameMode $gameMode): Collection
    {
        $newPlayerIds = $this->newPlayerIds($stakes, $gameMode->setting('winning_rounds'));

        if ($newPlayerIds === []) {
            return $outcomes;
        }

        return $outcomes
            ->groupBy(fn (DiceOutcome $outcome): int => count(array_filter(
                $newPlayerIds,
                fn (int $playerId): bool => $stakes->playerWins($playerId, $outcome),
            )))
            ->sortKeysDesc()
            ->first()
            ->values();
    }

    /**
     * Players in this round who played fewer than $winningRounds earlier rounds.
     *
     * @return list<int>
     */
    private function newPlayerIds(RoundStakes $stakes, int $winningRounds): array
    {
        if ($stakes->isEmpty() || $winningRounds < 1) {
            return [];
        }

        $earlierRoundsByPlayer = Bet::query()
            ->whereIn('user_id', $stakes->playerIds())
            ->where('round_id', '!=', $stakes->round->getKey())
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(DISTINCT round_id) as rounds_played')
            ->toBase()
            ->pluck('rounds_played', 'user_id');

        return array_values(array_filter(
            $stakes->playerIds(),
            fn (int $playerId): bool => (int) ($earlierRoundsByPlayer[$playerId] ?? 0) < $winningRounds,
        ));
    }
}
