<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateEarnMoneySettingsRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * What a player earns for inviting a friend: coins when the friend registers and a percent of the
 * friend's first deposit. 0 turns either one off.
 */
class EarnMoneySettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.earn-money', [
            'settings' => GameSetting::current(),
            'highestSignupBonus' => UpdateEarnMoneySettingsRequest::HIGHEST_SIGNUP_BONUS,
            'highestDepositPercent' => UpdateEarnMoneySettingsRequest::HIGHEST_DEPOSIT_PERCENT,
        ]);
    }

    public function update(UpdateEarnMoneySettingsRequest $request): RedirectResponse
    {
        GameSetting::current()->update($request->validated());

        return back()->with('status', 'Earn Money saved: ₹'.number_format($request->integer('referral_signup_bonus'))
            ." per registration and {$request->integer('referral_deposit_percent')}% of the first deposit. It applies from now on.");
    }
}
