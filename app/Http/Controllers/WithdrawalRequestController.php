<?php

namespace App\Http\Controllers;

use App\Game\RequestWithdrawal;
use App\Http\Requests\StoreWithdrawalRequest;
use Illuminate\Http\RedirectResponse;

class WithdrawalRequestController extends Controller
{
    /**
     * Hold the coins and file a demo withdrawal for an admin to review.
     */
    public function store(StoreWithdrawalRequest $request, RequestWithdrawal $requestWithdrawal): RedirectResponse
    {
        $withdrawalRequest = $requestWithdrawal->handle(
            $request->user(),
            (int) $request->validated('amount'),
            $request->validated('upi_id'),
        );

        return redirect()
            ->route('wallet', ['tab' => 'withdraw'])
            ->with('status', 'Withdrawal of ₹'.number_format($withdrawalRequest->amount).' requested. The coins are on hold until the admin reviews it.');
    }
}
