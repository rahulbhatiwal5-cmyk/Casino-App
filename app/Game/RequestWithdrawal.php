<?php

namespace App\Game;

use App\Enums\WalletTransactionType;
use App\Enums\WithdrawalMethod;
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
     * The whole amount leaves the balance; the player is told they receive it minus the tax.
     *
     * @param  array{method: WithdrawalMethod, upi_id?: ?string, upi_qr_path?: ?string, bank_account_name?: ?string, bank_account_number?: ?string, bank_ifsc?: ?string}  $payoutDetails
     *
     * @throws ValidationException when wagering is unfinished, a request is already pending or the balance is too low
     */
    public function handle(User $player, int $amount, array $payoutDetails): WithdrawalRequest
    {
        return DB::transaction(function () use ($player, $amount, $payoutDetails): WithdrawalRequest {
            /* Lock the player's row so two quick taps can't file two requests. */
            $lockedPlayer = User::query()->whereKey($player->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedPlayer->hasPendingWagering()) {
                throw ValidationException::withMessages(['amount' => 'Complete your wagering first: bet ₹'.number_format($lockedPlayer->wagering_remaining).' more to withdraw.']);
            }

            if ($player->withdrawalRequests()->where('status', WithdrawalStatus::Pending)->exists()) {
                throw ValidationException::withMessages(['amount' => 'You already have a withdrawal waiting for review.']);
            }

            $taxAmount = WithdrawalRequest::taxFor($amount);

            $withdrawalRequest = $player->withdrawalRequests()->create([
                ...$payoutDetails,
                'amount' => $amount,
                'tax_amount' => $taxAmount,
                'payout_amount' => $amount - $taxAmount,
                'status' => WithdrawalStatus::Pending,
            ]);

            try {
                $this->wallet->debit($player, $amount, WalletTransactionType::Withdrawal, $withdrawalRequest, 'Withdrawal requested to '.$withdrawalRequest->payoutTarget());
            } catch (InsufficientBalanceException) {
                throw ValidationException::withMessages(['amount' => 'Not enough balance for this withdrawal.']);
            }

            return $withdrawalRequest;
        });
    }
}
