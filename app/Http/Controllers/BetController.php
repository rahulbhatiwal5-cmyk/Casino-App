<?php

namespace App\Http\Controllers;

use App\Enums\Symbol;
use App\Game\PlaceBet;
use App\Game\RoundManager;
use App\Http\Requests\PlaceBetRequest;
use Illuminate\Http\JsonResponse;

class BetController extends Controller
{
    /**
     * Place a bet on the current round.
     */
    public function store(PlaceBetRequest $request, RoundManager $roundManager, PlaceBet $placeBet): JsonResponse
    {
        $player = $request->user();

        $bet = $placeBet->handle(
            $player,
            $roundManager->sync(),
            $request->enum('symbol', Symbol::class),
            $request->integer('amount'),
        );

        return response()->json([
            'bet' => ['symbol' => $bet->symbol->value, 'amount' => $bet->amount],
            'balance' => $player->balance,
            'wagering_remaining' => $player->wagering_remaining,
        ], 201);
    }
}
