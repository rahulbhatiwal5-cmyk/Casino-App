<?php

namespace App\Game;

use App\Enums\Symbol;
use App\Models\Bet;
use App\Models\Round;
use Illuminate\Support\Arr;

/**
 * House mode: picks the faces that pay real players the least for the round. Symbols no real
 * player bet on come first, then the ones with the smallest stake. Bots' bets are ignored.
 * When several faces cost the same (for example when nobody bet), one of them is picked at random.
 */
class HouseFavoredDice
{
    /**
     * @return list<Symbol>
     */
    public function pick(Round $round): array
    {
        $playerStakes = Bet::query()
            ->whereBelongsTo($round)
            ->whereRelation('user', 'is_bot', false)
            ->groupBy('symbol')
            ->selectRaw('symbol, SUM(amount) as total_amount')
            ->pluck('total_amount', 'symbol')
            ->map(fn (mixed $totalAmount): int => (int) $totalAmount);

        $outcomesByPayout = collect(Arr::crossJoin(...array_fill(0, DiceRoller::DICE_COUNT, Symbol::cases())))
            ->groupBy(fn (array $faces): int => $this->playerPayoutFor($faces, $playerStakes->all()));

        return array_values($outcomesByPayout->sortKeys()->first()->random());
    }

    /**
     * What real players would be paid back if the dice landed on $faces.
     *
     * @param  list<Symbol>  $faces
     * @param  array<string, int>  $playerStakes  total real-player stake keyed by symbol value
     */
    private function playerPayoutFor(array $faces, array $playerStakes): int
    {
        $matchesBySymbol = array_count_values(array_map(fn (Symbol $face): string => $face->value, $faces));
        $multipliers = config('game.payout_multipliers');

        $payout = 0;

        foreach ($playerStakes as $symbol => $stake) {
            $payout += $stake * ($multipliers[$matchesBySymbol[$symbol] ?? 0] ?? 0);
        }

        return $payout;
    }
}
