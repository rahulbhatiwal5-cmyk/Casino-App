<?php

namespace App\Enums;

enum WalletTransactionType: string
{
    case Deposit = 'deposit';
    case DepositBonus = 'deposit_bonus';
    case Bet = 'bet';
    case Win = 'win';
    case AdminCredit = 'admin_credit';
    case AdminDebit = 'admin_debit';
    case Withdrawal = 'withdrawal';
    case WithdrawalRefund = 'withdrawal_refund';
    case ReferralBonus = 'referral_bonus';
    case WelcomeBonus = 'welcome_bonus';

    /**
     * Label shown in the player's wallet history.
     */
    public function label(): string
    {
        return match ($this) {
            self::Deposit => 'Money added',
            self::DepositBonus => 'Coupon bonus',
            self::Bet => 'Bet placed',
            self::Win => 'Winnings',
            self::AdminCredit => 'Admin credit',
            self::AdminDebit => 'Admin deduction',
            self::Withdrawal => 'Withdrawal',
            self::WithdrawalRefund => 'Withdrawal refunded',
            self::ReferralBonus => 'Invite bonus',
            self::WelcomeBonus => 'Welcome bonus',
        };
    }
}
