<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a wallet debit is larger than the user's balance.
 */
class InsufficientBalanceException extends RuntimeException
{
    //
}
