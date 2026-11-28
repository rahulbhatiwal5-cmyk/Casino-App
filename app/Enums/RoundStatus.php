<?php

namespace App\Enums;

enum RoundStatus: string
{
    /** Dice not rolled yet; bets are accepted until the round's betting_closes_at. */
    case Open = 'open';

    /** Dice rolled and every bet paid out. */
    case Settled = 'settled';
}
