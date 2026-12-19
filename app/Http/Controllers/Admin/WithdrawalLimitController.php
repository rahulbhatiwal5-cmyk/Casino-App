<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWithdrawalLimitsRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;

/**
 * The smallest and largest amount a player may ask to withdraw in one request.
 */
class WithdrawalLimitController extends Controller
{
    public function update(UpdateWithdrawalLimitsRequest $request): RedirectResponse
    {
        GameSetting::current()->update($request->validated());

        return back()->with('status', 'Withdrawal limits set to ₹'.number_format($request->integer('min_withdrawal')).' – ₹'.number_format($request->integer('max_withdrawal')).'. They apply to new withdrawals right away.');
    }
}
