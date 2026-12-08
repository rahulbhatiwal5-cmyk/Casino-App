<?php

namespace App\Enums;

/**
 * Why an inviter earned a reward from a friend who used their invite link.
 */
enum ReferralRewardReason: string
{
    case Signup = 'signup';
    case FirstDeposit = 'first_deposit';

    /**
     * Short label shown next to the reward on the Earn Money page.
     */
    public function label(): string
    {
        return match ($this) {
            self::Signup => 'Friend joined',
            self::FirstDeposit => 'First deposit bonus',
        };
    }
}
