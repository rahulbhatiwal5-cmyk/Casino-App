<?php

namespace App\Game\Modes;

use App\Models\GameMode;
use Illuminate\Support\Collection;

/**
 * House mode: keeps the outcomes that pay real players the least. Symbols no real player bet on
 * come first, then the ones with the smallest stake. With no real bets every outcome is kept.
 */
class HouseModeStrategy implements ResultModeStrategy
{
    public function narrow(Collection $outcomes, RoundStakes $stakes, GameMode $gameMode): Collection
    {
        if ($stakes->isEmpty()) {
            return $outcomes;
        }

        return $outcomes
            ->groupBy(fn (DiceOutcome $outcome): int => $stakes->totalPayoutFor($outcome))
            ->sortKeys()
            ->first()
            ->values();
    }
}
