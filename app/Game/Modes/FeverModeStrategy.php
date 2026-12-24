<?php

namespace App\Game\Modes;

use App\Models\GameMode;
use Illuminate\Support\Collection;

/**
 * Fever mode: the dice land so that as many real players as possible get back more than they staked,
 * every round. Among equally good outcomes the ones where fewer of the others lose coins are kept.
 * Players who bet on different symbols can't always all win (there are only three dice).
 * With no real bets every outcome is kept.
 */
class FeverModeStrategy implements ResultModeStrategy
{
    public function narrow(Collection $outcomes, RoundStakes $stakes, GameMode $gameMode): Collection
    {
        if ($stakes->isEmpty()) {
            return $outcomes;
        }

        $playerIds = $stakes->playerIds();
        $scores = $outcomes->map(fn (DiceOutcome $outcome): array => [
            count(array_filter($playerIds, fn (int $playerId): bool => $stakes->playerWins($playerId, $outcome))),
            -count(array_filter($playerIds, fn (int $playerId): bool => $stakes->playerLoses($playerId, $outcome))),
        ]);
        $bestScore = $scores->max();

        return $outcomes->filter(fn (DiceOutcome $outcome, int $index): bool => $scores[$index] === $bestScore)->values();
    }
}
