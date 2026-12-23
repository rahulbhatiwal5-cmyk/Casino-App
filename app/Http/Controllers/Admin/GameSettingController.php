<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGameSettingsRequest;
use App\Http\Requests\Admin\UpdateWageringPercentRequest;
use App\Http\Requests\Admin\UpdateWelcomeBonusRequest;
use App\Http\Requests\Admin\UpdateWithdrawalLimitsRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GameSettingController extends Controller
{
    /**
     * Show the round timer options, the withdrawal limits, the welcome bonus, the wagering percent and the demo deposit QR picture.
     */
    public function edit(): View
    {
        $settings = GameSetting::current();

        return view('admin.settings', [
            'settings' => $settings,
            'depositQrUrl' => $settings->depositQrUrl(),
            'countdownOptions' => config('game.timing.countdown_options'),
            'timing' => config('game.timing'),
            'highestWithdrawalLimit' => UpdateWithdrawalLimitsRequest::HIGHEST_LIMIT,
            'highestWelcomeBonus' => UpdateWelcomeBonusRequest::HIGHEST_BONUS,
            'highestWageringPercent' => UpdateWageringPercentRequest::HIGHEST_PERCENT,
        ]);
    }

    public function update(UpdateGameSettingsRequest $request): RedirectResponse
    {
        GameSetting::current()->update($request->validated());

        return back()->with('status', "Round timer set to {$request->integer('countdown_seconds')} seconds. It applies from the next round.");
    }
}
