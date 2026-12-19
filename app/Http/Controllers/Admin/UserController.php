<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DepositStatus;
use App\Enums\WalletTransactionType;
use App\Enums\WithdrawalStatus;
use App\Exceptions\InsufficientBalanceException;
use App\Game\Wallet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustPlayerBalanceRequest;
use App\Http\Requests\Admin\UpdatePlayerRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Manage real (human) player accounts: search, edit details, change balance, block, reset password, delete.
 */
class UserController extends Controller
{
    private const PER_PAGE = 30;

    private const RECENT_ROWS = 20;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_BLOCKED = 'blocked';

    /**
     * Every real player, newest first, with search and an active / blocked filter.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([self::STATUS_ACTIVE, self::STATUS_BLOCKED])],
        ]);
        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? null;

        return view('admin.users', [
            'search' => $search,
            'status' => $status,
            'playerCount' => User::query()->players()->count(),
            'blockedCount' => User::query()->players()->where('is_active', false)->count(),
            'playerBalances' => (int) User::query()->players()->sum('balance'),
            'players' => User::query()
                ->players()
                ->when($search !== '', fn (Builder $query) => $this->applySearch($query, $search))
                ->when($status !== null, fn (Builder $query) => $query->where('is_active', $status === self::STATUS_ACTIVE))
                ->withCount('bets')
                ->withSum('bets', 'amount')
                ->withSum('bets', 'payout')
                ->latest('id')
                ->paginate(self::PER_PAGE)
                ->withQueryString(),
        ]);
    }

    /**
     * One player's profile, money summary, recent wallet history and bets, and every admin action.
     */
    public function show(User $player): View
    {
        $player->load('referrer:id,name')
            ->loadCount(['bets', 'referredPlayers'])
            ->loadSum('bets', 'amount')
            ->loadSum('bets', 'payout')
            ->loadSum(['depositRequests as approved_deposits_sum' => fn (Builder $query) => $query->where('status', DepositStatus::Approved)], 'amount')
            ->loadSum(['withdrawalRequests as approved_withdrawals_sum' => fn (Builder $query) => $query->where('status', WithdrawalStatus::Approved)], 'amount')
            ->loadCount(['withdrawalRequests as pending_withdrawals_count' => fn (Builder $query) => $query->where('status', WithdrawalStatus::Pending)]);

        return view('admin.user', [
            'player' => $player,
            'countryCodes' => RegisterRequest::COUNTRY_CODES,
            'maxAdjustment' => AdjustPlayerBalanceRequest::MAX_ADJUSTMENT,
            'maxWagering' => UpdatePlayerRequest::MAX_WAGERING,
            'walletTransactions' => $player->walletTransactions()->latest('id')->limit(self::RECENT_ROWS)->get(),
            'bets' => $player->bets()->latest('id')->limit(self::RECENT_ROWS)->get(),
        ]);
    }

    /**
     * Change the player's name, mobile number, email or wagering requirement.
     */
    public function update(UpdatePlayerRequest $request, User $player): RedirectResponse
    {
        $player->forceFill($request->validated())->save();

        return back()->with('status', "Saved {$player->name}'s details.");
    }

    /**
     * Add coins to, or take coins from, the player's balance. Every change is written to their wallet history.
     */
    public function adjustBalance(AdjustPlayerBalanceRequest $request, User $player, Wallet $wallet): RedirectResponse
    {
        $amount = (int) $request->validated('amount');

        if (! $request->isDeduction()) {
            $wallet->credit($player, $amount, WalletTransactionType::AdminCredit, description: $request->ledgerDescription());

            return back()->with('status', 'Added ₹'.number_format($amount)." to {$player->name}. New balance ₹".number_format($player->balance).'.');
        }

        try {
            $wallet->debit($player, $amount, WalletTransactionType::AdminDebit, description: $request->ledgerDescription());
        } catch (InsufficientBalanceException) {
            return back()->withErrors(['amount' => "{$player->name} only has ₹".number_format($player->fresh()->balance).', so ₹'.number_format($amount).' cannot be deducted.']);
        }

        return back()->with('status', 'Deducted ₹'.number_format($amount)." from {$player->name}. New balance ₹".number_format($player->balance).'.');
    }

    /**
     * Give the player a new password and sign out any "remember me" logins.
     */
    public function updatePassword(Request $request, User $player): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $player->forceFill([
            'password' => $validated['password'],
            'remember_token' => Str::random(60),
        ])->save();

        return back()->with('status', "Set a new password for {$player->name}.");
    }

    /**
     * Block the player (they are signed out and cannot log in) or unblock them.
     */
    public function toggleBlock(Request $request, User $player): RedirectResponse
    {
        if ($player->is_admin) {
            return back()->withErrors(['player' => 'Admin accounts cannot be blocked.']);
        }

        $player->forceFill(['is_active' => ! $player->is_active])->save();

        return back()->with('status', $player->is_active
            ? "{$player->name} is unblocked and can log in again."
            : "{$player->name} is blocked and will be signed out.");
    }

    /**
     * Delete the player and everything that belongs to them (bets, wallet history, requests, reports).
     */
    public function destroy(Request $request, User $player): RedirectResponse
    {
        if ($player->is_admin) {
            return back()->withErrors(['player' => 'Admin accounts cannot be deleted.']);
        }

        $request->validate([
            'confirm_mobile' => ['required', Rule::in([$player->mobile])],
        ], [
            'confirm_mobile.in' => 'Type the player\'s mobile number exactly to confirm the delete.',
        ]);

        $name = $player->name;
        $player->delete();

        return redirect()->route('admin.users.index')->with('status', "Deleted {$name}'s account.");
    }

    /**
     * Match the search against the player's id, name, mobile number, email or invite code.
     *
     * @param  Builder<User>  $query
     */
    private function applySearch(Builder $query, string $search): void
    {
        $query->where(function (Builder $query) use ($search): void {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('mobile', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('referral_code', $search);

            if (ctype_digit($search)) {
                $query->orWhereKey((int) $search);
            }
        });
    }
}
