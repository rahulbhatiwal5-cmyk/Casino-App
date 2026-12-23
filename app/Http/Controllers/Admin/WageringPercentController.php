<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateWageringPercentRequest;
use App\Models\GameSetting;
use Illuminate\Http\RedirectResponse;

/**
 * The percent of every approved deposit a player must bet before they can withdraw. 0 turns wagering off.
 */
class WageringPercentController extends Controller
{
    public function update(UpdateWageringPercentRequest $request): RedirectResponse
    {
        $wageringPercent = $request->integer('wagering_percent');

        GameSetting::current()->update(['wagering_percent' => $wageringPercent]);

        return back()->with('status', $wageringPercent > 0
            ? "Wagering set to {$wageringPercent}%. It applies to every deposit approved from now on."
            : 'Wagering turned off. Deposits approved from now on add no wagering.');
    }
}
