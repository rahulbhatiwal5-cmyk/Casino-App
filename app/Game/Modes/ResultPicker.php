<?php

namespace App\Game\Modes;

use App\Enums\ResultMode;
use App\Enums\Symbol;
use App\Game\DiceRoller;
use App\Models\GameMode;
use App\Models\Round;

/**
 * Decides a round's dice from the result modes the admin switched on.
 *
 * Starting from all 216 ways the dice can land, each switched-on mode in priority order keeps
 * only the outcomes it prefers, so a lower-priority mode only chooses among what the modes above
 * it left. A mode without a strategy (Random) stops there. One of the remaining outcomes is then
 * picked at random. When no mode narrowed anything, the dice are rolled the normal way.
 *
 * It runs inside settle(), a couple of seconds before the countdown ends, and only does a few
 * queries plus arithmetic over 216 outcomes, so the dice still reach players well before they land.
 */
class ResultPicker
{
    public function __construct(private DiceRoller $diceRoller) {}

    /**
     * @return array{dice: list<Symbol>, modes: list<ResultMode>} the dice, and the modes that shaped them
     */
    public function pick(Round $round): array
    {
        $gameModes = GameMode::enabledInPriorityOrder();
        $outcomes = DiceOutcome::all();
        $shapedBy = [];
        $stakes = null;

        foreach ($gameModes as $gameMode) {
            $strategyClass = $gameMode->mode->strategy();

            if ($strategyClass === null) {
                break;
            }

            $stakes ??= RoundStakes::for($round);
            $narrowed = app($strategyClass)->narrow($outcomes, $stakes, $gameMode);

            if ($narrowed->isNotEmpty() && $narrowed->count() < $outcomes->count()) {
                $outcomes = $narrowed;
                $shapedBy[] = $gameMode->mode;
            }
        }

        return [
            'dice' => $shapedBy === [] ? $this->diceRoller->roll() : $outcomes->random()->faces,
            'modes' => $shapedBy,
        ];
    }
}
