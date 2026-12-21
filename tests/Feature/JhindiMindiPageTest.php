<?php

namespace Tests\Feature;

use Tests\TestCase;

class JhindiMindiPageTest extends TestCase
{
    public function test_game_page_renders_board_dice_and_bet_button(): void
    {
        $response = $this->withoutVite()->get(route('jhindi-mindi'));

        $response->assertOk();
        $response->assertSee('data-dice-3d', false);
        $response->assertSee('data-dice-faces=\'["chidi","taj","lal-paan","hukum","flag","eent"]\'', false);
        $response->assertSeeInOrder(['Chidi', 'Taj', 'Lal Paan', 'Hukum', 'Flag', 'Eent']);
        $response->assertSeeInOrder(['PLACE BET', '<dialog'], false);
    }

    public function test_bet_popup_lets_player_pick_symbol_and_enter_any_amount(): void
    {
        $response = $this->withoutVite()->get(route('jhindi-mindi'));

        $response->assertSee('id="betDialog"', false);
        $response->assertSee('id="betAmount" type="number"', false);
        $response->assertSeeInOrder([
            'data-sheet-symbol="chidi"',
            'data-sheet-symbol="taj"',
            'data-sheet-symbol="lal-paan"',
            'data-sheet-symbol="hukum"',
            'data-sheet-symbol="flag"',
            'data-sheet-symbol="eent"',
        ], false);
        $response->assertSeeInOrder(['+₹10', '+₹50', '+₹100', '+₹500']);
        $response->assertSee('CONFIRM BET');
    }

    public function test_live_leaderboard_and_history_buttons_frame_the_board_and_bottom_navigation_is_shown(): void
    {
        $response = $this->withoutVite()->get(route('jhindi-mindi'));

        $response->assertSeeInOrder(['id="balance"', 'id="liveButton"', 'id="timer"', 'id="board"', 'id="historyButton"', 'id="placeBet"'], false);
        $response->assertSee('id="leaderboardDialog"', false);
        $response->assertSee('id="historyDialog"', false);
        $response->assertSeeInOrder(['Home', 'Earn Money', 'My Bets', 'Wallet', 'Profile']);
        $response->assertSee('href="'.route('jhindi-mindi').'" aria-current="page"', false);
    }

    public function test_guests_are_sent_to_the_register_page_to_bet(): void
    {
        $response = $this->withoutVite()->get(route('jhindi-mindi'));

        $response->assertSee('"registerUrl":'.json_encode(route('register')), false);
        $response->assertSee('window.location.href = CONFIG.registerUrl;', false);
        $response->assertSee("'REGISTER TO BET'", false);
    }

    public function test_timer_beeps_on_the_last_five_seconds(): void
    {
        $response = $this->withoutVite()->get(route('jhindi-mindi'));

        $response->assertSee('const COUNTDOWN_BEEPS = 5;', false);
        $response->assertSeeInOrder(['el.timer.classList.toggle', 'scheduleCountdownBeeps(round);'], false);
    }

    public function test_page_warns_that_it_is_a_demo_with_simulated_bots(): void
    {
        $response = $this->withoutVite()->get(route('jhindi-mindi'));

        $response->assertSee('Educational demo project.');
        $response->assertSee('Bot players are simulated and are included in the player counts, totals and name lists.');
        $response->assertSee('Results are not guaranteed to be random: the admin can decide the dice of any round.');
        $response->assertDontSee('Set by admin');
        $response->assertDontSee('set_by_admin');
    }

    public function test_win_popup_shows_the_amount_won_on_top_and_each_bet_below_only_when_a_bet_won(): void
    {
        $response = $this->withoutVite()->get(route('jhindi-mindi'));

        $response->assertSee('<ul class="win-bets" id="winBets"></ul>', false);
        $response->assertSee('countUpWinAmount(totalWin);', false);
        $response->assertSee('`Overall loss −₹${formatRupees(-overall)}`', false);
        $response->assertSee("won ? `✓ WON ₹\${formatRupees(bet.payout)}` : '✕ LOST'", false);
        $response->assertSeeInOrder(['} else if (totalWin > 0) {', 'showWinPopup(round, bets, totalWin, totalBet)'], false);
    }
}
