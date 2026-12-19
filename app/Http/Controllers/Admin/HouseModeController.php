<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateHouseModeRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;

/**
 * Turns house mode on or off. While it is on, every round without dice picked by hand lands
 * where real players win the least (see HouseFavoredDice), and players see it as "Set by admin".
 */
class HouseModeController extends Controller
{
    public function update(UpdateHouseModeRequest $request): RedirectResponse
    {
        GameSetting::current()->update(['house_mode' => $request->boolean('house_mode')]);

        return back()->with('status', $request->boolean('house_mode')
            ? 'House mode is on. Rounds land where real players win the least, from the next roll.'
            : 'House mode is off. Rounds roll randomly again.');
    }
}
