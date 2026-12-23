<?php

namespace App\Game;

use App\Enums\WalletTransactionType;
use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Creates a new player account once their mobile number is verified.
 */
class RegisterPlayer
{
    public function __construct(private Wallet $wallet, private ReferralRewards $referralRewards) {}

    /**
     * Create the account, credit the welcome bonus and record the inviter's reward to claim.
     *
     * @param  array{name: string, country_code: string, mobile: string, password: string, referral_code: ?string}  $details  password may already be hashed
     */
    public function handle(array $details): User
    {
        return DB::transaction(function () use ($details): User {
            $user = new User([
                'name' => $details['name'],
                'country_code' => $details['country_code'],
                'mobile' => $details['mobile'],
                'password' => $details['password'],
            ]);
            $user->referred_by = filled($details['referral_code'])
                ? User::query()->players()->where('referral_code', $details['referral_code'])->value('id')
                : null;
            $user->save();

            $welcomeBonus = GameSetting::current()->welcome_bonus;
            if ($welcomeBonus > 0) {
                $this->wallet->credit($user, $welcomeBonus, WalletTransactionType::WelcomeBonus, description: 'Free coins for joining');
            }

            $this->referralRewards->rewardSignup($user);

            return $user;
        });
    }
}
