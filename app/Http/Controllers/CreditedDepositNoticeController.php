<?php

namespace App\Http\Controllers;

use App\Models\DepositRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The player's pages ask this, while an add money request is waiting, whether the admin approved one.
 *
 * Each approved request is handed out once (and marked as shown), so its "Money added" popup never
 * opens twice, even with the game open in two tabs.
 */
class CreditedDepositNoticeController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $player = $request->user();
        $creditedRequest = $this->takeNextNotice($player);

        return response()->json([
            'notice' => $creditedRequest ? [
                'amount' => $creditedRequest->amount,
                'bonus_amount' => $creditedRequest->bonus_amount,
                'coupon_code' => $creditedRequest->coupon_code,
                'total' => $creditedRequest->totalCredit(),
                'balance' => (int) $player->fresh()->balance,
            ] : null,
            'keep_checking' => $player->isAwaitingDepositNews(),
        ]);
    }

    /**
     * The oldest approved request the player hasn't been told about, marked as told.
     */
    private function takeNextNotice(User $player): ?DepositRequest
    {
        $creditedRequest = $player->depositRequests()->awaitingPlayerNotice()->orderBy('reviewed_at')->orderBy('id')->first();

        if (! $creditedRequest) {
            return null;
        }

        /* Only the request that flips the timestamp shows the popup; another tab asking at the same moment gets nothing. */
        $markedAsShown = DepositRequest::query()
            ->whereKey($creditedRequest->getKey())
            ->whereNull('player_notified_at')
            ->update(['player_notified_at' => now()]);

        return $markedAsShown === 1 ? $creditedRequest : null;
    }
}
