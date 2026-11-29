<?php

namespace App\Game;

use App\Enums\WalletTransactionType;
use App\Enums\WithdrawalStatus;
use App\Exceptions\InsufficientBalanceException;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Takes the coins out of the player's balance and files a demo withdrawal for an admin to review.
 * Holding the coins straight away means they can't be bet while the request waits.
 */
class RequestWithdrawal
{
    public function __construct(private Wallet $wallet) {}

    /**
     * @throws ValidationException when a request is already pending or the balance is too low
     */
    public function handle(User $player, int $amount, string $upiId): WithdrawalRequest
    {
        return DB::transaction(function () use ($player, $amount, $upiId): WithdrawalRequest {
            /* Lock the player's row so two quick taps can't file two requests. */
            User::query()->whereKey($player->getKey())->lockForUpdate()->first();

            if ($player->withdrawalRequests()->where('status', WithdrawalStatus::Pending)->exists()) {
                throw ValidationException::withMessages(['amount' => 'You already have a withdrawal waiting for review.']);
            }

            $withdrawalRequest = $player->withdrawalRequests()->create([
                'amount' => $amount,
                'upi_id' => $upiId,
                'status' => WithdrawalStatus::Pending,
            ]);

            try {
                $this->wallet->debit($player, $amount, WalletTransactionType::Withdrawal, $withdrawalRequest, "Withdrawal requested to {$upiId}");
            } catch (InsufficientBalanceException) {
                throw ValidationException::withMessages(['amount' => 'Not enough balance for this withdrawal.']);
            }

            return $withdrawalRequest;
        });
    }
}
