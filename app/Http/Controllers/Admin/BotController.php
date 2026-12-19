<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WalletTransactionType;
use App\Game\Wallet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateBotSettingsRequest;
use App\Models\BotSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BotController extends Controller
{
    private const PER_PAGE = 30;

    private const MAX_BOTS_CREATED_AT_ONCE = 100;

    private const MAX_CREDIT = 1000000;

    /**
     * One-tap amounts offered for topping up every bot.
     */
    private const QUICK_CREDIT_AMOUNTS = [1000, 5000, 10000];

    private const MAX_NAME_LENGTH = 50;

    /**
     * Bot settings form and the list of bot players.
     */
    public function index(): View
    {
        $settings = BotSetting::current();
        $lowestBotBet = max($settings->min_bet_amount, config('game.min_bet'));

        return view('admin.bots', [
            'settings' => $settings,
            'activeBotCount' => User::query()->bots()->active()->count(),
            'botCount' => User::query()->bots()->count(),
            'lowestBotBet' => $lowestBotBet,
            'botsBelowLowestBetCount' => User::query()->bots()->where('balance', '<', $lowestBotBet)->count(),
            'quickCreditAmounts' => self::QUICK_CREDIT_AMOUNTS,
            'maxCredit' => self::MAX_CREDIT,
            'bots' => User::query()
                ->bots()
                ->withCount('bets')
                ->withSum('bets', 'amount')
                ->withSum('bets', 'payout')
                ->orderBy('id')
                ->paginate(self::PER_PAGE),
        ]);
    }

    public function updateSettings(UpdateBotSettingsRequest $request): RedirectResponse
    {
        BotSetting::current()->update($request->settings());

        return back()->with('status', 'Bot settings saved. Changes apply from the next round.');
    }

    /**
     * Switch one bot on or off. Inactive bots never bet.
     */
    public function toggle(User $bot): RedirectResponse
    {
        $bot->forceFill(['is_active' => ! $bot->is_active])->save();

        return back()->with('status', "{$bot->name} is now ".($bot->is_active ? 'active' : 'inactive').'.');
    }

    /**
     * Turn every bot on or off at once.
     */
    public function toggleAll(Request $request): RedirectResponse
    {
        $validated = $request->validate(['is_active' => ['required', 'boolean']]);

        User::query()->bots()->update(['is_active' => $validated['is_active']]);

        return back()->with('status', 'All bots are now '.($validated['is_active'] ? 'active' : 'inactive').'.');
    }

    /**
     * Change the name a bot shows to players.
     */
    public function rename(Request $request, User $bot): RedirectResponse
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:'.self::MAX_NAME_LENGTH]]);

        $oldName = $bot->name;
        $bot->forceFill(['name' => $validated['name']])->save();

        return back()->with('status', "Renamed {$oldName} to {$bot->name}.");
    }

    /**
     * Add coins to one bot.
     */
    public function credit(Request $request, User $bot, Wallet $wallet): RedirectResponse
    {
        $validated = $request->validate(['amount' => ['required', 'integer', 'between:1,'.self::MAX_CREDIT]]);

        $wallet->credit($bot, $validated['amount'], WalletTransactionType::AdminCredit, description: 'Admin top-up');

        return back()->with('status', "Added ₹{$validated['amount']} to {$bot->name}.");
    }

    /**
     * Add the same number of coins to every bot.
     */
    public function creditAll(Request $request, Wallet $wallet): RedirectResponse
    {
        $validated = $request->validate(['amount' => ['required', 'integer', 'between:1,'.self::MAX_CREDIT]]);

        $creditedBotCount = DB::transaction(function () use ($wallet, $validated): int {
            $creditedBotCount = 0;

            User::query()->bots()->lazyById()->each(function (User $bot) use ($wallet, $validated, &$creditedBotCount): void {
                $wallet->credit($bot, $validated['amount'], WalletTransactionType::AdminCredit, description: 'Admin top-up (all bots)');
                $creditedBotCount++;
            });

            return $creditedBotCount;
        });

        return back()->with('status', 'Added ₹'.number_format($validated['amount'])." to each of the {$creditedBotCount} bots.");
    }

    /**
     * Create more bot players.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'count' => ['required', 'integer', 'between:1,'.self::MAX_BOTS_CREATED_AT_ONCE],
            'starting_balance' => ['required', 'integer', 'between:0,'.self::MAX_CREDIT],
        ]);

        User::factory()->bot()->count($validated['count'])->create(['balance' => $validated['starting_balance']]);

        return back()->with('status', "Created {$validated['count']} bots.");
    }
}
