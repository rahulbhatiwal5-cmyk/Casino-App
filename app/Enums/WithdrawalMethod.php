<?php

namespace App\Enums;

/**
 * Where the player says a demo withdrawal should go. Nothing is ever really paid out.
 */
enum WithdrawalMethod: string
{
    case Upi = 'upi';
    case Bank = 'bank';

    /**
     * Label shown on the withdraw page and to the admin.
     */
    public function label(): string
    {
        return match ($this) {
            self::Upi => 'UPI',
            self::Bank => 'Bank account',
        };
    }
}
