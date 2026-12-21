<?php

namespace App\Game\Modes;

use App\Enums\Symbol;
use App\Game\DiceRoller;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * One way the dice can land, with how many dice show each symbol worked out once.
 */
final readonly class DiceOutcome
{
    /**
     * @param  list<Symbol>  $faces
     * @param  array<string, int>  $matchesBySymbol  dice showing each symbol, keyed by symbol value
     */
    private function __construct(
        public array $faces,
        public array $matchesBySymbol,
    ) {}

    /**
     * Every way the dice can land (6 × 6 × 6 = 216), each equally likely in a fair roll.
     *
     * @return Collection<int, DiceOutcome>
     */
    public static function all(): Collection
    {
        static $outcomes = null;

        $outcomes ??= array_map(
            fn (array $faces): DiceOutcome => new DiceOutcome(
                array_values($faces),
                array_count_values(array_map(fn (Symbol $face): string => $face->value, $faces)),
            ),
            Arr::crossJoin(...array_fill(0, DiceRoller::DICE_COUNT, Symbol::cases())),
        );

        return collect($outcomes);
    }

    /**
     * What these dice pay back for the given stakes (stake included, as the payout multipliers do).
     *
     * @param  array<string, int>  $stakesBySymbol
     */
    public function payoutFor(array $stakesBySymbol): int
    {
        $multipliers = config('game.payout_multipliers');
        $payout = 0;

        foreach ($stakesBySymbol as $symbol => $stake) {
            $payout += $stake * ($multipliers[$this->matchesBySymbol[$symbol] ?? 0] ?? 0);
        }

        return $payout;
    }
}
