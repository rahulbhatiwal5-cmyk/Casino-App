<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Http\Requests\StoreDepositRequest;
use Illuminate\Http\RedirectResponse;

class DepositRequestController extends Controller
{
    /**
     * Save the player's "I paid, here is my UTR" request for an admin to review.
     */
    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $request->user()->depositRequests()->create([
            ...$request->safe()->only(['amount', 'utr']),
            'status' => DepositStatus::Pending,
        ]);

        return redirect()
            ->route('wallet')
            ->with('status', 'Request sent! Money will be added once the admin verifies your UTR.');
    }
}
