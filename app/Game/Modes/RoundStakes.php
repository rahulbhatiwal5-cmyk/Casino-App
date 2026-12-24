<?php

namespace App\Game\Modes;

use App\Models\Bet;
use App\Models\Round;

/**
 * What each real player staked on each symbol in one round, read with a single query.
 * Bots' bets are left out: modes only care about real players.
 */
final readonly class RoundStakes
{
    /**
     * @param  array<int, array<string, int>>  $stakesByPlayer  stake per symbol value, keyed by player id
     * @param  array<string, int>  $totalStakesBySymbol  every real player's stake added up per symbol value
     */
    private function __construct(
        public Round $round,
        private array $stakesByPlayer,
        private array $totalStakesBySymbol,
    ) {}

    public static function for(Round $round): self
    {
        $stakesByPlayer = [];
        $totalStakesBySymbol = [];

        Bet::query()
            ->whereBelongsTo($round)
            ->whereRelation('user', 'is_bot', false)
            ->groupBy('user_id', 'symbol')
            ->selectRaw('user_id, symbol, SUM(amount) as total_amount')
            ->toBase()
            ->get()
            ->each(function (object $row) use (&$stakesByPlayer, &$totalStakesBySymbol): void {
                $stakesByPlayer[(int) $row->user_id][$row->symbol] = (int) $row->total_amount;
                $totalStakesBySymbol[$row->symbol] = ($totalStakesBySymbol[$row->symbol] ?? 0) + (int) $row->total_amount;
            });

        return new self($round, $stakesByPlayer, $totalStakesBySymbol);
    }

    public function isEmpty(): bool
    {
        return $this->stakesByPlayer === [];
    }

    /**
     * @return list<int>
     */
    public function playerIds(): array
    {
        return array_keys($this->stakesByPlayer);
    }

    /**
     * What every real player together would be paid back if the dice landed on $outcome.
     */
    public function totalPayoutFor(DiceOutcome $outcome): int
    {
        return $outcome->payoutFor($this->totalStakesBySymbol);
    }

    /**
     * Whether the player would get back more than they staked this round.
     */
    public function playerWins(int $playerId, DiceOutcome $outcome): bool
    {
        $stakesBySymbol = $this->stakesByPlayer[$playerId] ?? [];

        return $outcome->payoutFor($stakesBySymbol) > array_sum($stakesBySymbol);
    }

    /**
     * Whether the player would get back less than they staked this round.
     */
    public function playerLoses(int $playerId, DiceOutcome $outcome): bool
    {
        $stakesBySymbol = $this->stakesByPlayer[$playerId] ?? [];

        return $outcome->payoutFor($stakesBySymbol) < array_sum($stakesBySymbol);
    }
}
