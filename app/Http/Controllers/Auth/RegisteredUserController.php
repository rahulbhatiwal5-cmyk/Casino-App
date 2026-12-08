<?php

namespace App\Http\Controllers\Auth;

use App\Enums\WalletTransactionType;
use App\Game\ReferralRewards;
use App\Game\Wallet;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page, pre-filling the invite code from an invite link (?ref=CODE).
     */
    public function create(Request $request): View
    {
        $inviteCode = strtoupper(trim((string) $request->query('ref')));

        return view('auth.register', [
            'countryCodes' => RegisterRequest::COUNTRY_CODES,
            'inviteCode' => $inviteCode,
            'inviter' => $inviteCode === '' ? null : User::query()->players()->firstWhere('referral_code', $inviteCode),
            'welcomeBonus' => (int) config('game.welcome_bonus'),
        ]);
    }

    /**
     * Create the account, credit the welcome bonus, record the inviter's reward to claim, sign the player in and send them to the game.
     */
    public function store(RegisterRequest $request, Wallet $wallet, ReferralRewards $referralRewards): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $wallet, $referralRewards): User {
            $user = new User($request->safe()->only(['name', 'country_code', 'mobile', 'email', 'password']));
            $user->referred_by = $request->filled('referral_code')
                ? User::query()->players()->where('referral_code', $request->validated('referral_code'))->value('id')
                : null;
            $user->save();

            $welcomeBonus = (int) config('game.welcome_bonus');
            if ($welcomeBonus > 0) {
                $wallet->credit($user, $welcomeBonus, WalletTransactionType::WelcomeBonus, description: 'Free coins for joining');
            }

            $referralRewards->rewardSignup($user);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        $request->session()->regenerate();

        return redirect()->route('jhindi-mindi');
    }
}
