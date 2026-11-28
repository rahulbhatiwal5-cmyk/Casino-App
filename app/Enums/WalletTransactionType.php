<?php

namespace App\Enums;

enum WalletTransactionType: string
{
    case Deposit = 'deposit';
    case Bet = 'bet';
    case Win = 'win';
    case AdminCredit = 'admin_credit';

    /**
     * Label shown in the player's wallet history.
     */
    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Money added',
            self::Bet => 'Bet placed',
            self::Win => 'Winnings',
            self::AdminCredit => 'Admin credit',
        };
    }
}
