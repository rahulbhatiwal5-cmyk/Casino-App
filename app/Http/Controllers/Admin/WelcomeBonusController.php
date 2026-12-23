<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWelcomeBonusRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;

/**
 * The free demo coins every new player gets when they register. 0 turns the bonus off.
 */
class WelcomeBonusController extends Controller
{
    public function update(UpdateWelcomeBonusRequest $request): RedirectResponse
    {
        $welcomeBonus = $request->integer('welcome_bonus');

        GameSetting::current()->update(['welcome_bonus' => $welcomeBonus]);

        return back()->with('status', $welcomeBonus > 0
            ? 'Welcome bonus set to ₹'.number_format($welcomeBonus).'. New players get it from their next sign up.'
            : 'Welcome bonus turned off. New players get no free coins and the register page no longer shows the offer.');
    }
}
