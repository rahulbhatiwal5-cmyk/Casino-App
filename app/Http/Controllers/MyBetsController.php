<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class MyBetsController extends Controller
{
    private const BETS_PER_PAGE = 15;

    /**
     * List the player's bets, newest first, with each round's result once it is on screen.
     */
    public function __invoke(Request $request): View
    {
        return view('my-bets', [
            'bets' => $request->user()->bets()->with('round')->latest('id')->paginate(self::BETS_PER_PAGE),
        ]);
    }
}
