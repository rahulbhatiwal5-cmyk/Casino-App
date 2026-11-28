<?php

namespace App\Game;

use App\Enums\WalletTransactionType;
use App\Exceptions\InsufficientBalanceException;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Moves coins in and out of a user's balance and writes a ledger line for every change.
 *
 * Balances are changed with single atomic UPDATE statements, so two requests can never
 * spend the same coins twice.
 */
class Wallet
{
    public function credit(User $user, int $amount, WalletTransactionType $type, ?Model $reference = null, ?string $description = null): WalletTransaction
    {
        return DB::transaction(function () use ($user, $amount, $type, $reference, $description): WalletTransaction {
            User::query()->whereKey($user->getKey())->increment('balance', $amount);

            return $this->record($user, $amount, $type, $reference, $description);
        });
    }

    /**
     * @throws InsufficientBalanceException
     */
    public function debit(User $user, int $amount, WalletTransactionType $type, ?Model $reference = null, ?string $description = null): WalletTransaction
    {
        return DB::transaction(function () use ($user, $amount, $type, $reference, $description): WalletTransaction {
            $debited = User::query()
                ->whereKey($user->getKey())
                ->where('balance', '>=', $amount)
                ->decrement('balance', $amount);

            if ($debited === 0) {
                throw new InsufficientBalanceException("Not enough balance to debit {$amount}.");
            }

            return $this->record($user, -$amount, $type, $reference, $description);
        });
    }

    /**
     * Write the ledger line and sync the in-memory model with the stored balance.
     */
    private function record(User $user, int $signedAmount, WalletTransactionType $type, ?Model $reference, ?string $description): WalletTransaction
    {
        $user->balance = (int) User::query()->whereKey($user->getKey())->value('balance');
        $user->syncOriginalAttribute('balance');

        return $user->walletTransactions()->create([
            'type' => $type,
            'amount' => $signedAmount,
            'balance_after' => $user->balance,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'description' => $description,
        ]);
    }
}
