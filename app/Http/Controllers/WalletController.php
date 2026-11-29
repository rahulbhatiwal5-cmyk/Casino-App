<?php

namespace App\Http\Controllers;

use App\Enums\WithdrawalStatus;
use App\Http\Requests\StoreDepositRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class WalletController extends Controller
{
    private const RECENT_REQUESTS = 5;

    private const TRANSACTIONS_PER_PAGE = 15;

    /**
     * Quick-pick buttons on the "how much to add" step.
     *
     * @var list<int>
     */
    private const QUICK_DEPOSIT_AMOUNTS = [100, 500, 1000, 2000, 5000];

    /**
     * Show the balance, the "add money" and "withdraw" forms and the wallet history.
     *
     * Adding money is two steps: first the amount (?step=amount, the default), then the QR code
     * and UTR field (?step=pay&amount=500). A bad amount on the way to step two sends the
     * player back to step one with the error.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $player = $request->user();
        $activeTab = $request->query('tab') === 'withdraw' ? 'withdraw' : 'add';
        $depositStep = 'amount';
        $depositAmount = null;

        if ($activeTab === 'add' && $request->query('step') === 'pay') {
            $amountValidator = Validator::make($request->query(), ['amount' => StoreDepositRequest::amountRules()]);

            if ($amountValidator->fails()) {
                return redirect()->route('wallet')->withErrors($amountValidator)->withInput($request->only('amount'));
            }

            $depositStep = 'pay';
            $depositAmount = (int) $amountValidator->validated()['amount'];
        } elseif (is_numeric($request->query('amount'))) {
            /* "Change amount" from step two keeps what the player typed. */
            $depositAmount = (int) $request->query('amount');
        }

        return view('wallet', [
            'player' => $player,
            'activeTab' => $activeTab,
            'depositStep' => $depositStep,
            'depositAmount' => $depositAmount,
            'quickDepositAmounts' => self::QUICK_DEPOSIT_AMOUNTS,
            'depositRequests' => $player->depositRequests()->latest('id')->limit(self::RECENT_REQUESTS)->get(),
            'withdrawalRequests' => $player->withdrawalRequests()->latest('id')->limit(self::RECENT_REQUESTS)->get(),
            'pendingWithdrawal' => $player->withdrawalRequests()->where('status', WithdrawalStatus::Pending)->latest('id')->first(),
            'transactions' => $player->walletTransactions()->latest('id')->paginate(self::TRANSACTIONS_PER_PAGE)->withQueryString(),
            'depositQrUrl' => GameSetting::current()->depositQrUrl(),
            'minDeposit' => config('game.min_deposit'),
            'maxDeposit' => config('game.max_deposit'),
            'minWithdrawal' => config('game.min_withdrawal'),
            'maxWithdrawal' => config('game.max_withdrawal'),
        ]);
    }
}
