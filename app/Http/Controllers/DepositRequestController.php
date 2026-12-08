<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Http\Requests\StoreDepositRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DepositRequestController extends Controller
{
    /**
     * Quick-pick buttons on the "how much to add" step.
     *
     * @var list<int>
     */
    private const QUICK_DEPOSIT_AMOUNTS = [100, 500, 1000, 2000, 5000];

    /**
     * Show the add money page.
     *
     * Adding money is two steps: first the amount (the default), then the QR code and UTR field
     * (?step=pay&amount=500). A bad amount on the way to step two sends the player back to step
     * one with the error.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $depositStep = 'amount';
        $depositAmount = null;

        if ($request->query('step') === 'pay') {
            $amountValidator = Validator::make($request->query(), ['amount' => StoreDepositRequest::amountRules()]);

            if ($amountValidator->fails()) {
                return redirect()->route('wallet.deposits.create')->withErrors($amountValidator)->withInput($request->only('amount'));
            }

            $depositStep = 'pay';
            $depositAmount = (int) $amountValidator->validated()['amount'];
        } elseif (is_numeric($request->query('amount'))) {
            /* "Change amount" from step two keeps what the player typed. */
            $depositAmount = (int) $request->query('amount');
        }

        return view('add-money', [
            'player' => $request->user(),
            'depositStep' => $depositStep,
            'depositAmount' => $depositAmount,
            'quickDepositAmounts' => self::QUICK_DEPOSIT_AMOUNTS,
            'depositQrUrl' => GameSetting::current()->depositQrUrl(),
            'minDeposit' => config('game.min_deposit'),
            'maxDeposit' => config('game.max_deposit'),
        ]);
    }

    /**
     * Save the player's "I paid, here is my UTR" request for an admin to review, then show the success popup on the wallet.
     */
    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $depositRequest = $request->user()->depositRequests()->create([
            ...$request->safe()->only(['amount', 'utr']),
            'status' => DepositStatus::Pending,
        ]);

        return redirect()
            ->route('wallet', ['history' => 'deposits'])
            ->with('status', 'Request sent! Money will be added once the admin verifies your UTR.')
            ->with('depositSubmitted', ['amount' => $depositRequest->amount, 'utr' => $depositRequest->utr]);
    }
}
