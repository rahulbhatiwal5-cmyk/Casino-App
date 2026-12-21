<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Symbol;
use App\Game\RoundManager;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetRoundResultRequest;
use App\Models\Bet;
use App\Models\GameMode;
use App\Models\Round;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Live view of the running round: what real players bet on each symbol, picking the dice by hand
 * and the result modes (see GameModeController). Players are not told which rounds the admin decided;
 * the game page and Help page say in general that the admin can decide results.
 */
class ControlController extends Controller
{
    public function show(RoundManager $roundManager): View
    {
        return view('admin.control', $this->liveData($roundManager->sync()));
    }

    /**
     * The live part of the control page; the page fetches it every couple of seconds.
     */
    public function live(RoundManager $roundManager): View
    {
        return view('admin.partials.control-live', $this->liveData($roundManager->sync()));
    }

    public function setResult(SetRoundResultRequest $request, Round $round): RedirectResponse
    {
        return $this->changeResult($round, function (Round $lockedRound) use ($request): string {
            $lockedRound->forceFill(['admin_dice' => $request->dice(), 'admin_dice_set_by' => $request->user()->id])->save();

            return "Round #{$lockedRound->id} will land on ".$request->dice()->map->label()->implode(' · ').'.';
        });
    }

    public function clearResult(Round $round): RedirectResponse
    {
        return $this->changeResult($round, function (Round $lockedRound): string {
            $lockedRound->forceFill(['admin_dice' => null, 'admin_dice_set_by' => null])->save();

            return "Round #{$lockedRound->id} will roll randomly.";
        });
    }

    /**
     * Lock the round so settling can't roll it halfway through the change, and refuse once it has rolled.
     *
     * @param  callable(Round): string  $change  returns the status message
     */
    private function changeResult(Round $round, callable $change): RedirectResponse
    {
        return DB::transaction(function () use ($round, $change): RedirectResponse {
            $lockedRound = Round::query()->whereKey($round->getKey())->lockForUpdate()->first();

            if (! $lockedRound->canHaveResultSet()) {
                return back()->withErrors(['dice' => "Round #{$lockedRound->id}'s dice are already rolled."]);
            }

            return back()->with('status', $change($lockedRound));
        });
    }

    /**
     * @return array{round: Round, playerBets: Collection<int, Bet>, symbolTotals: list<array{symbol: Symbol, players: int, playerAmount: int, botAmount: int}>, activeModes: Collection<int, GameMode>}
     */
    private function liveData(Round $round): array
    {
        $round->loadMissing(['adminDiceSetter:id,name', 'presetResult:id,round_id']);

        $playerBets = $round->bets()
            ->whereRelation('user', 'is_bot', false)
            ->with('user:id,name')
            ->latest('id')
            ->get();

        $botAmounts = $round->bets()
            ->whereRelation('user', 'is_bot', true)
            ->groupBy('symbol')
            ->selectRaw('symbol, SUM(amount) as total_amount')
            ->pluck('total_amount', 'symbol');

        $symbolTotals = array_map(function (Symbol $symbol) use ($playerBets, $botAmounts): array {
            $betsOnSymbol = $playerBets->where('symbol', $symbol);

            return [
                'symbol' => $symbol,
                'players' => $betsOnSymbol->unique('user_id')->count(),
                'playerAmount' => (int) $betsOnSymbol->sum('amount'),
                'botAmount' => (int) ($botAmounts[$symbol->value] ?? 0),
            ];
        }, Symbol::cases());

        return ['round' => $round, 'playerBets' => $playerBets, 'symbolTotals' => $symbolTotals, 'activeModes' => GameMode::enabledInPriorityOrder()];
    }
}
