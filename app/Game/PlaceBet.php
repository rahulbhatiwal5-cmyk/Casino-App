<?php

namespace App\Game;

use App\Enums\Symbol;
use App\Enums\WalletTransactionType;
use App\Exceptions\BetRejectedException;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Bet;
use App\Models\Round;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Places one bet for a player or bot, enforcing every game rule.
 */
class PlaceBet
{
    public function __construct(private Wallet $wallet) {}

    /**
     * @throws BetRejectedException
     */
    public function handle(User $user, Round $round, Symbol $symbol, int $amount): Bet
    {
        $minimumBet = config('game.min_bet');
        $maximumBets = config('game.max_bets_per_round');

        if ($amount < $minimumBet) {
            throw new BetRejectedException("Minimum bet is ₹{$minimumBet}.");
        }

        return DB::transaction(function () use ($user, $round, $symbol, $amount, $maximumBets): Bet {
            /* Lock the player's row so two quick taps can't both slip under the bet limit. */
            $lockedPlayer = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if (! $round->isAcceptingBets()) {
                throw new BetRejectedException('Bets are closed for this round.');
            }

            if (Bet::query()->whereBelongsTo($round)->whereBelongsTo($user)->count() >= $maximumBets) {
                throw new BetRejectedException("You can place only {$maximumBets} bets per round.");
            }

            $bet = $round->bets()->create([
                'user_id' => $user->getKey(),
                'symbol' => $symbol,
                'amount' => $amount,
            ]);

            try {
                $this->wallet->debit($user, $amount, WalletTransactionType::Bet, $bet, "Bet on {$symbol->label()}, round #{$round->getKey()}");
            } catch (InsufficientBalanceException) {
                throw new BetRejectedException('Not enough balance. Add money to your wallet.');
            }

            $this->lowerWagering($user, $lockedPlayer->wagering_remaining, $amount);

            return $bet;
        });
    }

    /**
     * Every coin bet counts toward the wagering the player must finish before withdrawing.
     */
    private function lowerWagering(User $user, int $wageringRemaining, int $amount): void
    {
        $user->wagering_remaining = max(0, $wageringRemaining - $amount);
        $user->syncOriginalAttribute('wagering_remaining');

        if ($wageringRemaining > 0) {
            User::query()->whereKey($user->getKey())->update(['wagering_remaining' => $user->wagering_remaining]);
        }
    }
}
