<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Round Timing (seconds)
    |--------------------------------------------------------------------------
    |
    | The countdown length is picked by the admin from "countdown_options".
    | Bets close when "betting_lock" seconds are left. The server rolls the
    | dice "reveal" seconds before 0 so every screen already knows the faces
    | when the countdown hits 0; then the dice hop up and land ("hop") and
    | the result stays on screen ("result") before the next round starts.
    |
    | Round length = countdown + hop + result.
    |
    */

    'timing' => [
        'countdown_options' => [10, 30, 60],
        'betting_lock' => 5,
        'reveal' => 2,
        'hop' => 1,
        'result' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Betting Limits
    |--------------------------------------------------------------------------
    */

    'min_bet' => 10,

    'max_bets_per_round' => 2,

    /*
    |--------------------------------------------------------------------------
    | Payout Multipliers
    |--------------------------------------------------------------------------
    |
    | Keyed by how many of the three dice show the bet's symbol. The stake is
    | multiplied by this value and paid back to the player (stake included).
    |
    */

    'payout_multipliers' => [
        1 => 2,
        2 => 3,
        3 => 4,
    ],

    /*
    |--------------------------------------------------------------------------
    | Deposits
    |--------------------------------------------------------------------------
    */

    'min_deposit' => 100,

    'max_deposit' => 50000,

    /*
    |--------------------------------------------------------------------------
    | Withdrawals (demo only: an approved withdrawal never sends real money)
    |--------------------------------------------------------------------------
    */

    /* The minimum and maximum withdrawal amounts are set by the admin on the Game Settings page. */

    /* Percent taken out of every withdrawal; the player receives the rest. */
    'withdrawal_tax_percent' => 5,

    /*
    |--------------------------------------------------------------------------
    | Wagering
    |--------------------------------------------------------------------------
    |
    | When a deposit is approved, this percent of it is added to the player's
    | wagering. Every bet lowers the wagering by its stake, and the player
    | can't withdraw until it reaches 0 (₹100 added = ₹50 to bet first).
    |
    */

    'wagering_percent' => 50,

    /*
    |--------------------------------------------------------------------------
    | Welcome Bonus (demo coins)
    |--------------------------------------------------------------------------
    |
    | Every new player gets these coins in their wallet the moment they
    | register. Set it to 0 to turn the bonus off.
    |
    */

    'welcome_bonus' => 20,

    /*
    |--------------------------------------------------------------------------
    | Invite Bonuses (demo coins)
    |--------------------------------------------------------------------------
    |
    | A player who shares their invite link gets "signup_bonus" coins when a
    | friend registers with it, plus "first_deposit_percent" of that friend's
    | first deposit once an admin approves it. Later deposits earn nothing.
    |
    */

    'referral' => [
        'signup_bonus' => 10,
        'first_deposit_percent' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Bots
    |--------------------------------------------------------------------------
    |
    | How many bot players the BotSeeder creates and the coins each starts
    | with. Day-to-day bot behaviour is controlled from the admin panel.
    |
    | "time_slots" splits the betting window into the slots the admin sets
    | a bot count for. The seconds fit a 60s timer (55s of betting); with a
    | shorter timer every slot shrinks in proportion. "min_bots" and
    | "max_bots" are the defaults for a fresh settings row.
    |
    */

    'bots' => [
        'count' => 90,
        'starting_balance' => 10000,
        'time_slots' => [
            ['from' => 0, 'to' => 10, 'min_bots' => 2, 'max_bots' => 5],
            ['from' => 10, 'to' => 20, 'min_bots' => 5, 'max_bots' => 10],
            ['from' => 20, 'to' => 30, 'min_bots' => 5, 'max_bots' => 10],
            ['from' => 30, 'to' => 40, 'min_bots' => 10, 'max_bots' => 15],
            ['from' => 40, 'to' => 55, 'min_bots' => 10, 'max_bots' => 20],
        ],
        'default_symbol_weight' => 10,
    ],

];
