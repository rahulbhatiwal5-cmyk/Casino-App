<?php

namespace App\Http\Controllers\Admin;

use App\Game\Modes\NewPlayerWinStrategy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateGameModesRequest;
use App\Models\GameMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The result modes (house mode, new player win, random, ...): switch each on or off and set the
 * order they are applied in. Changes apply from the next dice roll.
 */
class GameModeController extends Controller
{
    public function index(): View
    {
        $gameModes = GameMode::allInPriorityOrder();

        return view('admin.modes', [
            'gameModes' => $gameModes,
            'enabledModes' => $gameModes->where('is_enabled', true)->values(),
            'maxWinningRounds' => NewPlayerWinStrategy::MAX_WINNING_ROUNDS,
        ]);
    }

    public function update(UpdateGameModesRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            foreach (GameMode::allInPriorityOrder() as $gameMode) {
                $gameMode->update($request->attributesFor($gameMode));
            }
        });

        $enabledLabels = GameMode::enabledInPriorityOrder()->map(fn (GameMode $gameMode): string => $gameMode->mode->label());

        return back()->with('status', $enabledLabels->isEmpty()
            ? 'All modes are off. Rounds roll randomly from the next roll.'
            : 'Modes saved: '.$enabledLabels->implode(' → ').'. Changes apply from the next roll.');
    }
}
