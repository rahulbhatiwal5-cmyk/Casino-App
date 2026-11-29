<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGameSettingsRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class GameSettingController extends Controller
{
    /**
     * Show the round timer options and the demo deposit QR picture.
     */
    public function edit(): View
    {
        $settings = GameSetting::current();

        return view('admin.settings', [
            'settings' => $settings,
            'depositQrUrl' => $settings->depositQrUrl(),
            'countdownOptions' => config('game.timing.countdown_options'),
            'timing' => config('game.timing'),
        ]);
    }

    public function update(UpdateGameSettingsRequest $request): RedirectResponse
    {
        GameSetting::current()->update($request->validated());

        return back()->with('status', "Round timer set to {$request->integer('countdown_seconds')} seconds. It applies from the next round.");
    }
}
