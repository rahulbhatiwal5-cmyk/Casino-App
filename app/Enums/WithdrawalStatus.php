<?php

namespace App\Enums;

/**
 * A demo withdrawal: the coins leave the balance when it is requested (Pending), an admin then
 * marks it Approved (no real money is ever sent) or Rejected (the coins are refunded).
 */
enum WithdrawalStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
