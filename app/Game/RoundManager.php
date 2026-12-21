<?php

namespace App\Game;

use App\Enums\RoundStatus;
use App\Enums\Symbol;
use App\Enums\WalletTransactionType;
use App\Game\Modes\ResultPicker;
use App\Models\Bet;
use App\Models\GameSetting;
use App\Models\PresetResult;
use App\Models\Round;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Opens rounds back to back and rolls the dice / pays out rounds that are due.
 *
 * Every visitor's poll and the game:run loop call sync(), so the game keeps moving even when
 * the loop isn't running (bots only bet while it runs).
 */
class RoundManager
{
    private const OPEN_ROUND_LOCK = 'game:open-round';

    public function __construct(
        private ResultPicker $resultPicker,
        private Wallet $wallet,
    ) {}

    /**
     * Settle every round whose dice are due, then return the round running right now.
     */
    public function sync(?CarbonInterface $now = null): Round
    {
        $now ??= now();

        $this->settleDueRounds($now);

        return $this->current($now);
    }

    /**
     * The round running at $now. When the last round is over the next one opens, using the
     * admin's current timer setting and the first preset result waiting in the queue.
     */
    public function current(?CarbonInterface $now = null): Round
    {
        $now ??= now();

        $latestRound = $this->latestRound();
        if ($latestRound !== null && $now->lessThan($latestRound->ends_at)) {
            return $latestRound;
        }

        /* Only one process may open the next round; the others wait and then reuse it. */
        return Cache::lock(self::OPEN_ROUND_LOCK, 10)->block(5, function () use ($now): Round {
            $latestRound = $this->latestRound();
            if ($latestRound !== null && $now->lessThan($latestRound->ends_at)) {
                return $latestRound;
            }

            return $this->openRound($this->nextStart($latestRound, $now));
        });
    }

    /**
     * Create the round starting at $startsAt. A preset result pinned to the new round's number, or
     * else the first one waiting in the queue, becomes its admin dice, exactly as if the admin had
     * set them by hand on the Control page. A pinned preset leaves the queue untouched.
     */
    private function openRound(CarbonInterface $startsAt): Round
    {
        return DB::transaction(function () use ($startsAt): Round {
            $existingRound = Round::query()->where('starts_at', $startsAt)->first();

            if ($existingRound !== null) {
                return $existingRound;
            }

            $round = Round::query()->create(['starts_at' => $startsAt, ...$this->timeline($startsAt)]);

            $presetResult = PresetResult::query()->whereNull('used_at')->where('round_number', $round->id)->lockForUpdate()->first()
                ?? PresetResult::query()->waiting()->lockForUpdate()->first();

            if ($presetResult !== null) {
                $round->forceFill(['admin_dice' => $presetResult->dice, 'admin_dice_set_by' => $presetResult->created_by])->save();
                $presetResult->update(['round_id' => $round->id, 'used_at' => now()]);
            }

            return $round;
        });
    }

    private function latestRound(): ?Round
    {
        return Round::query()->latest('starts_at')->first();
    }

    /**
     * Rounds run back to back. After a pause (nobody playing, game loop stopped) the next
     * round starts fresh from now instead of from the old round's end.
     */
    private function nextStart(?Round $latestRound, CarbonInterface $now): CarbonInterface
    {
        if ($latestRound !== null && $now->lessThan($latestRound->ends_at->copy()->addSeconds($this->roundLength()))) {
            return $latestRound->ends_at->copy();
        }

        return $now->copy()->startOfSecond();
    }

    /**
     * @return array<string, mixed>
     */
    private function timeline(CarbonInterface $startsAt): array
    {
        $timing = config('game.timing');
        $resultAt = $startsAt->copy()->addSeconds(GameSetting::current()->countdown_seconds);

        return [
            'status' => RoundStatus::Open,
            'betting_closes_at' => $resultAt->copy()->subSeconds($timing['betting_lock']),
            'rolls_at' => $resultAt->copy()->subSeconds($timing['reveal']),
            'result_at' => $resultAt,
            'ends_at' => $resultAt->copy()->addSeconds($timing['hop'] + $timing['result']),
        ];
    }

    /**
     * Total seconds of a round with the current timer setting.
     */
    public function roundLength(): int
    {
        $timing = config('game.timing');

        return GameSetting::current()->countdown_seconds + $timing['hop'] + $timing['result'];
    }

    /**
     * @return Collection<int, Round> the rounds settled by this call
     */
    public function settleDueRounds(?CarbonInterface $now = null): Collection
    {
        return Round::query()
            ->where('status', RoundStatus::Open)
            ->where('rolls_at', '<=', $now ?? now())
            ->orderBy('id')
            ->get()
            ->filter(fn (Round $round): bool => $this->settle($round))
            ->values();
    }

    /**
     * Roll the dice for the round and pay every winning bet. Dice the admin picked by hand come
     * first; otherwise the result modes the admin switched on decide (see ResultPicker).
     *
     * @return bool false when another process settled the round first
     */
    public function settle(Round $round): bool
    {
        return DB::transaction(function () use ($round): bool {
            $lockedRound = Round::query()->whereKey($round->getKey())->lockForUpdate()->first();

            if ($lockedRound->isSettled()) {
                return false;
            }

            if ($lockedRound->admin_dice !== null) {
                $lockedRound->dice = $lockedRound->admin_dice;
            } else {
                $result = $this->resultPicker->pick($lockedRound);
                $lockedRound->dice = collect($result['dice']);
                $lockedRound->result_modes = $result['modes'] === [] ? null : collect($result['modes']);
            }

            foreach (Symbol::cases() as $symbol) {
                $this->scoreBetsOn($lockedRound, $symbol);
            }

            $this->payWinners($lockedRound);

            $lockedRound->status = RoundStatus::Settled;
            $lockedRound->settled_at = now();
            $lockedRound->save();

            $round->setRawAttributes($lockedRound->getAttributes(), sync: true);

            return true;
        });
    }

    /**
     * Store the dice matches and payout on every bet placed on $symbol in one query.
     */
    private function scoreBetsOn(Round $round, Symbol $symbol): void
    {
        $matches = $round->matchesFor($symbol);
        $multiplier = config('game.payout_multipliers')[$matches] ?? 0;

        Bet::query()
            ->whereBelongsTo($round)
            ->where('symbol', $symbol)
            ->update([
                'matches' => $matches,
                'payout' => DB::raw('amount * '.(int) $multiplier),
            ]);
    }

    /**
     * Credit each winner once with the total of their winning bets for the round.
     */
    private function payWinners(Round $round): void
    {
        $payoutsByUser = Bet::query()
            ->whereBelongsTo($round)
            ->where('payout', '>', 0)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(payout) as total_payout')
            ->pluck('total_payout', 'user_id');

        if ($payoutsByUser->isEmpty()) {
            return;
        }

        User::query()->whereKey($payoutsByUser->keys())->get()->each(
            fn (User $winner) => $this->wallet->credit(
                $winner,
                (int) $payoutsByUser[$winner->getKey()],
                WalletTransactionType::Win,
                $round,
                "Round #{$round->getKey()} winnings",
            ),
        );
    }
}
