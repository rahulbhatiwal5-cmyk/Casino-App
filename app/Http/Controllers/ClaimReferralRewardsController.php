<?php

namespace App\Http\Controllers;

use App\Game\ClaimReferralRewards;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ClaimReferralRewardsController extends Controller
{
    /**
     * Move the player's unclaimed invite rewards into their wallet.
     */
    public function __invoke(Request $request, ClaimReferralRewards $claimReferralRewards): RedirectResponse
    {
        $claimedAmount = $claimReferralRewards->handle($request->user());

        return redirect()
            ->route('earn-money')
            ->with('status', $claimedAmount > 0
                ? '₹'.number_format($claimedAmount).' added to your wallet. Keep inviting to earn more!'
                : 'There are no rewards to claim right now.');
    }
}
