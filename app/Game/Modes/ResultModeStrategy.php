<?php

namespace App\Game\Modes;

use App\Models\GameMode;
use Illuminate\Support\Collection;

/**
 * How one result mode narrows down the dice a round may land on.
 */
interface ResultModeStrategy
{
    /**
     * Keep only the outcomes this mode prefers. Must return at least one of $outcomes; return
     * them all when the mode has no preference for this round (for example nobody it cares about bet).
     *
     * @param  Collection<int, DiceOutcome>  $outcomes
     * @return Collection<int, DiceOutcome>
     */
    public function narrow(Collection $outcomes, RoundStakes $stakes, GameMode $gameMode): Collection;
}
