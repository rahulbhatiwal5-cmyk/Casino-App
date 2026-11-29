<?php

namespace App\Enums;

/**
 * What a player's "report a problem" message is about.
 */
enum ProblemReportCategory: string
{
    case AddMoney = 'add_money';
    case Withdrawal = 'withdrawal';
    case Game = 'game';
    case Account = 'account';
    case Other = 'other';

    /**
     * Label shown on the report form and in the admin panel.
     */
    public function label(): string
    {
        return match ($this) {
            self::AddMoney => 'Add money / deposit',
            self::Withdrawal => 'Withdrawal',
            self::Game => 'Game, bets or results',
            self::Account => 'Account or login',
            self::Other => 'Something else',
        };
    }
}
