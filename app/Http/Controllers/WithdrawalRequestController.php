<?php

namespace App\Http\Controllers;

use App\Enums\WithdrawalStatus;
use App\Game\RequestWithdrawal;
use App\Http\Requests\StoreWithdrawalRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WithdrawalRequestController extends Controller
{
    private const RECENT_REQUESTS = 5;

    /**
     * Show the withdraw form, or the coins on hold while a withdrawal waits for the admin.
     */
    public function create(Request $request): View
    {
        $player = $request->user();

        return view('withdraw', [
            'player' => $player,
            'withdrawalRequests' => $player->withdrawalRequests()->latest('id')->limit(self::RECENT_REQUESTS)->get(),
            'pendingWithdrawal' => $player->withdrawalRequests()->where('status', WithdrawalStatus::Pending)->latest('id')->first(),
            'minWithdrawal' => config('game.min_withdrawal'),
            'maxWithdrawal' => config('game.max_withdrawal'),
        ]);
    }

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
            ->route('wallet.withdrawals.create')
            ->with('status', 'Withdrawal of ₹'.number_format($withdrawalRequest->amount).' requested. The coins are on hold until the admin reviews it.');
    }
}
