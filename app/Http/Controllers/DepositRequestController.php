<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Http\Requests\StoreDepositRequest;
use Illuminate\Http\RedirectResponse;

class DepositRequestController extends Controller
{
    /**
     * Save the player's "I paid, here is my UTR" request for an admin to review, then show the success popup.
     */
    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $depositRequest = $request->user()->depositRequests()->create([
            ...$request->safe()->only(['amount', 'utr']),
            'status' => DepositStatus::Pending,
        ]);

        return redirect()
            ->route('wallet')
            ->with('status', 'Request sent! Money will be added once the admin verifies your UTR.')
            ->with('depositSubmitted', ['amount' => $depositRequest->amount, 'utr' => $depositRequest->utr]);
    }
}
