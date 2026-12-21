<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GameMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_top_bar_shows_player_name_and_wallet_balance_on_the_left_and_menu_button_on_the_right(): void
    {
        $player = User::factory()->withBalance(2500)->create(['name' => 'Asha Verma']);

        $this->withoutVite()->actingAs($player)->get(route('jhindi-mindi'))
            ->assertOk()
            ->assertSeeInOrder([
                'class="topbar-player"',
                'class="player-avatar" aria-hidden="true">A</span>',
                'Welcome',
                'class="player-name"',
                'Asha Verma',
                'class="balance" href="'.route('wallet').'"',
                '<span>₹<span id="balance">2,500</span></span>',
                'class="topbar-actions"',
                'id="menuButton"',
            ], false);
    }

    public function test_round_number_is_shown_just_under_the_board(): void
    {
        $this->withoutVite()->get(route('jhindi-mindi'))
            ->assertSeeInOrder(['data-symbol="flag"', '</section>', 'class="round-badge"', 'id="round"', 'data-dice-3d'], false);
    }

    public function test_signed_in_menu_links_to_every_player_page(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create())->get(route('jhindi-mindi'))
            ->assertSee('id="menuDialog"', false)
            ->assertSeeInOrder(['My Profile', 'Wallet', 'Add Money', 'Withdraw', 'My Bets', 'Invite &amp; Earn', 'Result History', 'How to Play', 'Help Center', 'Report a Problem', 'Logout'], false)
            ->assertSee('href="'.route('profile').'"', false)
            ->assertSee('href="'.route('wallet.deposits.create').'"', false)
            ->assertSee('href="'.route('wallet.withdrawals.create').'"', false)
            ->assertSee('href="'.route('help').'"', false)
            ->assertSee('href="'.route('report.create').'"', false)
            ->assertDontSee('Admin Panel');
    }

    public function test_admins_also_get_the_admin_panel_link(): void
    {
        $this->withoutVite()->actingAs(User::factory()->admin()->create())->get(route('jhindi-mindi'))
            ->assertSee('Admin Panel')
            ->assertSee('href="'.route('admin.dashboard').'"', false);
    }

    public function test_guest_menu_offers_login_register_and_help(): void
    {
        $this->withoutVite()->get(route('jhindi-mindi'))
            ->assertSeeInOrder(['Login', 'Create Account', 'Result History', 'How to Play', 'Help Center'])
            ->assertDontSee('Report a Problem')
            ->assertDontSee('My Profile');
    }

    public function test_help_center_is_open_to_everyone_and_explains_the_demo(): void
    {
        $this->withoutVite()->get(route('help'))
            ->assertOk()
            ->assertSeeInOrder(['How to play', 'Wallet: add money &amp; withdraw', 'Invite &amp; earn', 'About this app'], false)
            ->assertSee('there is no real money to win, add or withdraw')
            ->assertSee('Results are not guaranteed to be random: the admin can decide the dice of any round')
            ->assertSee('href="'.route('report.create').'"', false);
    }
}
