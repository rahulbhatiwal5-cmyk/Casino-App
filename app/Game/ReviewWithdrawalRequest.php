<?php

namespace App\Game;

use App\Enums\WalletTransactionType;
use App\Enums\WithdrawalStatus;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Marks a pending demo withdrawal as approved (no real money is sent; the coins were already
 * taken when it was requested) or rejects it and gives the coins back.
 */
class ReviewWithdrawalRequest
{
    public function __construct(private Wallet $wallet) {}

    public function approve(WithdrawalRequest $withdrawalRequest, User $admin): void
    {
        DB::transaction(function () use ($withdrawalRequest, $admin): void {
            $this->lockPending($withdrawalRequest)->update([
                'status' => WithdrawalStatus::Approved,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ]);
        });
    }

    public function reject(WithdrawalRequest $withdrawalRequest, User $admin, ?string $note): void
    {
        DB::transaction(function () use ($withdrawalRequest, $admin, $note): void {
            $pendingRequest = $this->lockPending($withdrawalRequest);

            $pendingRequest->update([
                'status' => WithdrawalStatus::Rejected,
                'admin_note' => $note,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ]);

            $this->wallet->credit(
                $pendingRequest->user,
                $pendingRequest->amount,
                WalletTransactionType::WithdrawalRefund,
                $pendingRequest,
                'Withdrawal rejected, coins returned',
            );
        });
    }

    /**
     * Lock the row so two admins clicking at once can't review the same request twice.
     *
     * @throws ValidationException when the request was already reviewed
     */
    private function lockPending(WithdrawalRequest $withdrawalRequest): WithdrawalRequest
    {
        $lockedRequest = WithdrawalRequest::query()->whereKey($withdrawalRequest->getKey())->lockForUpdate()->firstOrFail();

        if (! $lockedRequest->isPending()) {
            throw ValidationException::withMessages(['withdrawal' => 'This request was already reviewed.']);
        }

        return $lockedRequest;
    }
}
