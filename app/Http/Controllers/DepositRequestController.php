<?php

namespace App\Http\Controllers;

use App\Enums\DepositStatus;
use App\Http\Requests\StoreDepositRequest;
use App\Models\Coupon;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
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
     * Adding money is two steps: first the amount and an optional coupon (the default), then the QR
     * code and UTR field (?step=pay&amount=500&coupon=BONUS100). A bad amount or coupon on the way to
     * step two sends the player back to step one with the error.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $depositStep = 'amount';
        $depositAmount = null;
        $chosenCoupon = null;
        $chosenCouponCode = filled($request->query('coupon')) ? Coupon::normalizeCode((string) $request->query('coupon')) : null;

        if ($request->query('step') === 'pay') {
            $amountValidator = Validator::make(
                [...$request->query(), 'coupon' => $chosenCouponCode],
                ['amount' => StoreDepositRequest::amountRules(), 'coupon' => StoreDepositRequest::couponRules()],
                ['coupon.exists' => 'This coupon is not available any more.'],
            )->after(fn (ValidatorInstance $validator) => StoreDepositRequest::ensureCouponFitsAmount($validator));

            if ($amountValidator->fails()) {
                return redirect()->route('wallet.deposits.create')->withErrors($amountValidator)->withInput($request->only('amount', 'coupon'));
            }

            $depositStep = 'pay';
            $depositAmount = (int) $amountValidator->validated()['amount'];
            $chosenCoupon = Coupon::findActiveByCode($chosenCouponCode);
        } elseif (is_numeric($request->query('amount'))) {
            /* "Change amount" from step two keeps what the player typed. */
            $depositAmount = (int) $request->query('amount');
        }

        $settings = GameSetting::current();

        return view('add-money', [
            'player' => $request->user(),
            'depositStep' => $depositStep,
            'depositAmount' => $depositAmount,
            'coupons' => Coupon::query()->active()->orderBy('min_amount')->get(),
            'chosenCoupon' => $chosenCoupon,
            'chosenCouponCode' => $chosenCouponCode,
            'quickDepositAmounts' => self::QUICK_DEPOSIT_AMOUNTS,
            'depositQrUrl' => $settings->depositQrUrl(),
            'wageringPercent' => $settings->wagering_percent,
            'wageringAmount' => $settings->wageringFor((int) $depositAmount + (int) $chosenCoupon?->bonus_amount),
            'minDeposit' => config('game.min_deposit'),
            'maxDeposit' => config('game.max_deposit'),
        ]);
    }

    /**
     * Save the player's "I paid, here is my UTR" request for an admin to review, then show the success popup on the wallet.
     */
    public function store(StoreDepositRequest $request): RedirectResponse
    {
        $coupon = $request->coupon();

        $depositRequest = $request->user()->depositRequests()->create([
            ...$request->safe()->only(['amount', 'utr']),
            'coupon_id' => $coupon?->getKey(),
            'coupon_code' => $coupon?->code,
            'bonus_amount' => $coupon?->bonus_amount ?? 0,
            'status' => DepositStatus::Pending,
        ]);

        return redirect()
            ->route('wallet', ['history' => 'deposits'])
            ->with('status', 'Request sent! Money will be added once the admin verifies your UTR.')
            ->with('depositSubmitted', [
                'amount' => $depositRequest->amount,
                'utr' => $depositRequest->utr,
                'coupon_code' => $depositRequest->coupon_code,
                'bonus_amount' => $depositRequest->bonus_amount,
            ]);
    }
}
