<?php

namespace App\Game;

use App\Enums\DepositStatus;
use App\Enums\WalletTransactionType;
use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Approves (crediting the player's wallet) or rejects a pending "add money" request.
 */
class ReviewDepositRequest
{
    public function __construct(private Wallet $wallet, private ReferralRewards $referralRewards) {}

    public function approve(DepositRequest $depositRequest, User $admin): void
    {
        DB::transaction(function () use ($depositRequest, $admin): void {
            $pendingRequest = $this->lockPending($depositRequest);

            $pendingRequest->update([
                'status' => DepositStatus::Approved,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ]);

            $this->wallet->credit(
                $pendingRequest->user,
                $pendingRequest->amount,
                WalletTransactionType::Deposit,
                $pendingRequest,
                "Deposit approved (UTR {$pendingRequest->utr})",
            );

            $this->referralRewards->rewardFirstDeposit($pendingRequest);
        });
    }

    public function reject(DepositRequest $depositRequest, User $admin, ?string $note): void
    {
        DB::transaction(function () use ($depositRequest, $admin, $note): void {
            $this->lockPending($depositRequest)->update([
                'status' => DepositStatus::Rejected,
                'admin_note' => $note,
                'reviewed_by' => $admin->getKey(),
                'reviewed_at' => now(),
            ]);
        });
    }

    /**
     * Lock the row so two admins clicking at once can't approve the same request twice.
     *
     * @throws ValidationException when the request was already reviewed
     */
    private function lockPending(DepositRequest $depositRequest): DepositRequest
    {
        $lockedRequest = DepositRequest::query()->whereKey($depositRequest->getKey())->lockForUpdate()->firstOrFail();

        if (! $lockedRequest->isPending()) {
            throw ValidationException::withMessages(['deposit' => 'This request was already reviewed.']);
        }

        return $lockedRequest;
    }
}
