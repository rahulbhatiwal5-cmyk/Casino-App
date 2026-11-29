<?php

namespace Tests\Feature;

use App\Models\Bet;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PlayerPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function playerPages(): array
    {
        return [
            'my bets' => ['my-bets'],
            'profile' => ['profile'],
            'earn money' => ['earn-money'],
        ];
    }

    #[DataProvider('playerPages')]
    public function test_guests_are_sent_to_login(string $routeName): void
    {
        $this->get(route($routeName))->assertRedirect(route('login'));
    }

    #[DataProvider('playerPages')]
    public function test_player_pages_show_the_bottom_navigation_with_the_current_page_marked(string $routeName): void
    {
        $this->withoutVite()->actingAs(User::factory()->create())->get(route($routeName))
            ->assertOk()
            ->assertSeeInOrder(['Home', 'Earn Money', 'My Bets', 'Wallet', 'Profile'])
            ->assertSee('href="'.route($routeName).'" aria-current="page"', false);
    }

    public function test_my_bets_lists_only_the_players_own_bets_with_their_outcome(): void
    {
        $player = User::factory()->create();
        $wonRound = Round::factory()->settled(['taj', 'taj', 'flag'])->startingAt(now()->subMinutes(5))->create();
        $lostRound = Round::factory()->settled(['eent', 'eent', 'eent'])->startingAt(now()->subMinutes(3))->create();

        Bet::factory()->for($player)->for($wonRound)->create(['symbol' => 'taj', 'amount' => 100, 'matches' => 2, 'payout' => 300]);
        Bet::factory()->for($player)->for($lostRound)->create(['symbol' => 'hukum', 'amount' => 40, 'matches' => 0, 'payout' => 0]);
        Bet::factory()->for($wonRound)->create(['symbol' => 'flag', 'amount' => 777]);

        $this->withoutVite()->actingAs($player)->get(route('my-bets'))
            ->assertOk()
            ->assertSeeInOrder(['Hukum', '−₹40', 'Lost', 'Taj', '+₹300', 'Won'])
            ->assertSee('Taj · Taj · Flag')
            ->assertDontSee('₹777');
    }

    public function test_my_bets_keeps_the_result_secret_until_the_countdown_ends(): void
    {
        $player = User::factory()->create();
        $rolledRound = Round::factory()->settled(['taj', 'taj', 'taj'])->startingAt(now()->subSeconds(59))->create();
        Bet::factory()->for($player)->for($rolledRound)->create(['symbol' => 'taj', 'amount' => 100, 'matches' => 3, 'payout' => 400]);

        $this->withoutVite()->actingAs($player)->get(route('my-bets'))
            ->assertSee('Pending')
            ->assertDontSee('+₹400')
            ->assertDontSee('Taj · Taj · Taj');
    }

    public function test_profile_shows_account_details_and_betting_totals(): void
    {
        $player = User::factory()->withBalance(2500)->create(['name' => 'Asha Verma']);
        $round = Round::factory()->settled(['taj', 'taj', 'flag'])->startingAt(now()->subMinutes(5))->create();
        Bet::factory()->for($player)->for($round)->create(['symbol' => 'taj', 'amount' => 100, 'payout' => 300]);
        Bet::factory()->for($player)->for($round)->create(['symbol' => 'chidi', 'amount' => 50, 'payout' => 0]);

        $this->withoutVite()->actingAs($player)->get(route('profile'))
            ->assertOk()
            ->assertSee('Asha Verma')
            ->assertSee($player->mobile)
            ->assertSee('₹2,500')
            ->assertSeeInOrder(['2', 'Bets placed', '₹150', 'Total bet', '₹300', 'Total won'])
            ->assertSee('action="'.route('logout').'"', false);
    }

    public function test_earn_money_page_says_it_is_coming_soon_and_uses_demo_coins(): void
    {
        $this->withoutVite()->actingAs(User::factory()->create())->get(route('earn-money'))
            ->assertOk()
            ->assertSee('Coming soon')
            ->assertSee('no real money to earn or withdraw');
    }
}
