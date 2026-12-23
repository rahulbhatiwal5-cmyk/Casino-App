<?php

namespace App\Game;

use App\Enums\DepositStatus;
use App\Enums\WalletTransactionType;
use App\Models\DepositRequest;
use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Approves (crediting the player's wallet, the coupon bonus and adding wagering) or rejects a pending "add money" request.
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

            if ($pendingRequest->bonus_amount > 0) {
                $this->wallet->credit(
                    $pendingRequest->user,
                    $pendingRequest->bonus_amount,
                    WalletTransactionType::DepositBonus,
                    $pendingRequest,
                    "Coupon {$pendingRequest->coupon_code} bonus",
                );
            }

            $this->addWagering($pendingRequest);

            $this->referralRewards->rewardFirstDeposit($pendingRequest);
        });
    }

    /**
     * The player must bet the admin's wagering percent of the deposit and its coupon bonus before they can withdraw.
     */
    private function addWagering(DepositRequest $approvedRequest): void
    {
        $wageringAmount = GameSetting::current()->wageringFor($approvedRequest->totalCredit());

        if ($wageringAmount > 0) {
            User::query()->whereKey($approvedRequest->user_id)->increment('wagering_remaining', $wageringAmount);
        }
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
