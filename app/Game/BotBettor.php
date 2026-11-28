<?php

namespace App\Game;

use App\Enums\Symbol;
use App\Exceptions\BetRejectedException;
use App\Models\BotSetting;
use App\Models\Round;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Places bot bets over the betting window, following the admin's bot settings.
 *
 * The betting window is split into the time slots from config('game.bots.time_slots'). Each round
 * picks how many bots bet in each slot (random within the admin's min–max for that slot) and spreads
 * them evenly over the slot. Call it every tick (the game:run loop does).
 */
class BotBettor
{
    private const AMOUNT_STEP = 10;

    /**
     * A slot's bots are all in one second before the slot ends, so the last tick never misses one.
     */
    private const SLOT_FINISH_EARLY_SECONDS = 1;

    public function __construct(private PlaceBet $placeBet) {}

    /**
     * @return int number of bets placed by this call
     */
    public function placeBets(Round $round, ?CarbonInterface $now = null): int
    {
        $now ??= now();
        $settings = BotSetting::current();

        if (! $settings->is_enabled || ! $round->isAcceptingBets($now)) {
            return 0;
        }

        $round->bot_slot_targets ??= $this->pickSlotTargets($settings);
        $round->save();

        $botsAlreadyBet = $round->bets()->whereRelation('user', 'is_bot', true)->distinct()->count('user_id');
        $botsToBetNow = $this->botsDueBy($round, $now) - $botsAlreadyBet;

        if ($botsToBetNow <= 0) {
            return 0;
        }

        return $this->availableBots($round, $settings)
            ->inRandomOrder()
            ->limit($botsToBetNow)
            ->get()
            ->sum(fn (User $bot): int => $this->betAsBot($bot, $round, $settings));
    }

    /**
     * How many bots bet in each time slot this round: random within the admin's range per slot.
     * When that adds up to more bots than are active, every slot is scaled down in proportion.
     *
     * @return list<int>
     */
    private function pickSlotTargets(BotSetting $settings): array
    {
        $targets = array_map(
            fn (array $range): int => random_int($range['min'], max($range['max'], $range['min'])),
            $settings->bots_per_time_slot,
        );

        $activeBots = User::query()->bots()->active()->count();
        $totalBots = array_sum($targets);

        if ($totalBots <= $activeBots) {
            return $targets;
        }

        return $this->shareOut($activeBots, $targets);
    }

    /**
     * Split $total in proportion to $weights, handing the leftover units to the largest remainders.
     *
     * @param  list<int>  $weights
     * @return list<int>
     */
    private function shareOut(int $total, array $weights): array
    {
        $weightSum = array_sum($weights);
        $exactShares = array_map(fn (int $weight): float => $total * $weight / $weightSum, $weights);
        $shares = array_map(fn (float $share): int => (int) floor($share), $exactShares);

        $remainders = array_map(fn (float $exact, int $share): float => $exact - $share, $exactShares, $shares);
        arsort($remainders);

        foreach (array_slice(array_keys($remainders), 0, $total - array_sum($shares)) as $slot) {
            $shares[$slot]++;
        }

        return $shares;
    }

    /**
     * How many bots should have bet by $now: every earlier slot in full plus the elapsed part of the
     * current one. Slots are set for a 60s timer and shrink in proportion for shorter timers.
     */
    private function botsDueBy(Round $round, CarbonInterface $now): int
    {
        $slots = config('game.bots.time_slots');
        $scale = $round->starts_at->diffInSeconds($round->betting_closes_at) / end($slots)['to'];
        $secondsIntoRound = $round->starts_at->diffInSeconds($now);
        $botsDue = 0.0;

        foreach ($slots as $index => $slot) {
            $slotStart = $slot['from'] * $scale;
            $spreadOver = ($slot['to'] - $slot['from']) * $scale - self::SLOT_FINISH_EARLY_SECONDS;
            $progress = $spreadOver > 0 ? ($secondsIntoRound - $slotStart) / $spreadOver : ($secondsIntoRound >= $slotStart ? 1 : 0);

            $botsDue += ($round->bot_slot_targets[$index] ?? 0) * min(1, max(0, $progress));
        }

        $wholeBots = (int) floor($botsDue);
        $carriedBot = random_int(1, 1000) <= ($botsDue - $wholeBots) * 1000 ? 1 : 0;

        return $wholeBots + $carriedBot;
    }

    /**
     * @return Builder<User>
     */
    private function availableBots(Round $round, BotSetting $settings): Builder
    {
        return User::query()
            ->bots()
            ->active()
            ->where('balance', '>=', max($settings->min_bet_amount, config('game.min_bet')))
            ->whereDoesntHave('bets', fn (Builder $bets) => $bets->whereBelongsTo($round));
    }

    /**
     * Place 1 to max_bets_per_bot bets on different symbols, picked by the admin's symbol weights.
     *
     * @return int bets placed
     */
    private function betAsBot(User $bot, Round $round, BotSetting $settings): int
    {
        $betCount = random_int(1, min($settings->max_bets_per_bot, config('game.max_bets_per_round')));
        $placed = 0;

        foreach ($this->pickSymbols($settings, $betCount) as $symbol) {
            $amount = $this->randomAmount($settings, $bot->balance);

            if ($amount < config('game.min_bet')) {
                break;
            }

            try {
                $this->placeBet->handle($bot, $round, $symbol, $amount);
                $placed++;
            } catch (BetRejectedException) {
                break;
            }
        }

        return $placed;
    }

    /**
     * Draw up to $count different symbols, each with a chance in proportion to its weight.
     * A symbol with weight 0 is never picked.
     *
     * @return list<Symbol>
     */
    private function pickSymbols(BotSetting $settings, int $count): array
    {
        $weights = [];
        foreach (Symbol::cases() as $symbol) {
            if ($settings->symbolWeight($symbol) > 0) {
                $weights[$symbol->value] = $settings->symbolWeight($symbol);
            }
        }

        $picked = [];
        while (count($picked) < $count && $weights !== []) {
            $roll = random_int(1, array_sum($weights));

            foreach ($weights as $value => $weight) {
                $roll -= $weight;

                if ($roll <= 0) {
                    $picked[] = Symbol::from($value);
                    unset($weights[$value]);
                    break;
                }
            }
        }

        return $picked;
    }

    /**
     * A random multiple of 10 between the admin's min and max bet, never more than the bot can afford.
     */
    private function randomAmount(BotSetting $settings, int $balance): int
    {
        $lowestStep = (int) ceil($settings->min_bet_amount / self::AMOUNT_STEP);
        $highestStep = (int) floor(min($settings->max_bet_amount, $balance) / self::AMOUNT_STEP);

        if ($highestStep < $lowestStep) {
            return 0;
        }

        return random_int($lowestStep, $highestStep) * self::AMOUNT_STEP;
    }
}
