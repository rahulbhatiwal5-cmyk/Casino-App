<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Thrown when a bet breaks a game rule (betting closed, bet limit reached, not enough balance...).
 */
class BetRejectedException extends RuntimeException
{
    /**
     * Render the exception as a 422 JSON response the game page can show in the bet popup.
     */
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 422);
    }
}
