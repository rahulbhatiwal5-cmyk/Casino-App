<?php

namespace App\Game;

use App\Enums\Symbol;

/**
 * Picks the faces for a round. Swap this binding in the container to change how results are decided.
 */
class DiceRoller
{
    public const DICE_COUNT = 3;

    /**
     * @return list<Symbol>
     */
    public function roll(): array
    {
        $symbols = Symbol::cases();

        return array_map(
            fn (): Symbol => $symbols[random_int(0, count($symbols) - 1)],
            range(1, self::DICE_COUNT),
        );
    }
}
