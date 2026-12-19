<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\BotSetting;
use App\Models\GameSetting;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_saves_bot_settings(): void
    {
        $slots = [['min' => 0, 'max' => 2], ['min' => 3, 'max' => 3], ['min' => 1, 'max' => 5], ['min' => 4, 'max' => 9], ['min' => 10, 'max' => 30]];
        $weights = ['chidi' => 50, 'taj' => 10, 'lal-paan' => 0, 'hukum' => 5, 'flag' => 5, 'eent' => 30];

        $this->actingAs(User::factory()->admin()->create())->put(route('admin.bots.settings.update'), [
            'is_enabled' => '0',
            'bots_per_time_slot' => array_map(fn (array $range) => array_map('strval', $range), $slots),
            'min_bet_amount' => '20',
            'max_bet_amount' => '900',
            'max_bets_per_bot' => '1',
            'symbol_weights' => array_map('strval', $weights),
        ])->assertSessionHasNoErrors();

        $settings = BotSetting::current();
        $this->assertFalse($settings->is_enabled);
        $this->assertEquals($slots, $settings->bots_per_time_slot);
        $this->assertSame([20, 900, 1], [$settings->min_bet_amount, $settings->max_bet_amount, $settings->max_bets_per_bot]);
        $this->assertEquals($weights, $settings->symbol_weights);
    }

    public function test_bot_settings_ranges_must_make_sense(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->put(route('admin.bots.settings.update'), [
            'is_enabled' => '1',
            'bots_per_time_slot' => [['min' => 1, 'max' => 2], ['min' => 8, 'max' => 3], ['min' => 1, 'max' => 2], ['min' => 1, 'max' => 2]],
            'min_bet_amount' => 5,
            'max_bet_amount' => 100,
            'max_bets_per_bot' => 3,
            'symbol_weights' => ['chidi' => 10, 'taj' => 10, 'lal-paan' => 10, 'hukum' => 10, 'flag' => 101],
        ]);

        $response->assertSessionHasErrors([
            'bots_per_time_slot' => 'The bots per time slot field must contain 5 items.',
            'bots_per_time_slot.1.max' => 'The maximum bots for 10–20s field must be greater than or equal to 8.',
            'min_bet_amount' => 'The minimum bot bet field must be at least 10.',
            'max_bets_per_bot' => 'The bets per bot field must be between 1 and 2.',
            'symbol_weights' => 'The symbol weights field must contain entries for: chidi, taj, lal-paan, hukum, flag, eent.',
            'symbol_weights.flag' => 'The Flag weight field must not be greater than 100.',
        ]);
        $this->assertTrue(BotSetting::current()->is_enabled);
    }

    public function test_at_least_one_symbol_needs_a_weight(): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->put(route('admin.bots.settings.update'), [
            'is_enabled' => '1',
            'bots_per_time_slot' => array_fill(0, 5, ['min' => 1, 'max' => 2]),
            'min_bet_amount' => 10,
            'max_bet_amount' => 100,
            'max_bets_per_bot' => 2,
            'symbol_weights' => ['chidi' => 0, 'taj' => 0, 'lal-paan' => 0, 'hukum' => 0, 'flag' => 0, 'eent' => 0],
        ]);

        $response->assertSessionHasErrors(['symbol_weights' => 'Give at least one symbol a weight above 0.']);
    }

    public function test_bots_page_shows_the_time_slot_and_symbol_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.bots.index'))
            ->assertOk()
            ->assertSee('name="bots_per_time_slot[4][max]"', false)
            ->assertSee('40–55 sec')
            ->assertSee('name="symbol_weights[lal-paan]"', false);
    }

    public function test_admin_switches_a_bot_off_and_tops_up_its_coins(): void
    {
        $admin = User::factory()->admin()->create();
        $bot = User::factory()->bot()->create(['balance' => 100]);

        $this->actingAs($admin)->post(route('admin.bots.toggle', $bot));
        $this->actingAs($admin)->post(route('admin.bots.credit', $bot), ['amount' => 250]);

        $bot->refresh();
        $this->assertFalse($bot->is_active);
        $this->assertSame(350, $bot->balance);
    }

    public function test_admin_renames_a_bot(): void
    {
        $bot = User::factory()->bot()->create(['name' => 'Old Name']);

        $this->actingAs(User::factory()->admin()->create())
            ->patch(route('admin.bots.rename', $bot), ['name' => 'Lucky Raju'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Renamed Old Name to Lucky Raju.');

        $this->assertSame('Lucky Raju', $bot->fresh()->name);
    }

    public function test_bot_name_is_required_and_short(): void
    {
        $bot = User::factory()->bot()->create(['name' => 'Old Name']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch(route('admin.bots.rename', $bot), ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($admin)->patch(route('admin.bots.rename', $bot), ['name' => str_repeat('a', 51)])->assertSessionHasErrors('name');

        $this->assertSame('Old Name', $bot->fresh()->name);
    }

    public function test_bot_routes_refuse_real_players(): void
    {
        $player = User::factory()->withBalance(100)->create(['name' => 'Real Player']);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.bots.credit', $player), ['amount' => 250])->assertNotFound();
        $this->actingAs($admin)->patch(route('admin.bots.rename', $player), ['name' => 'Hijacked'])->assertNotFound();

        $this->assertSame(100, $player->fresh()->balance);
        $this->assertSame('Real Player', $player->fresh()->name);
    }

    public function test_admin_creates_bots_and_credits_all_of_them(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.bots.store'), ['count' => 3, 'starting_balance' => 500]);
        $this->actingAs($admin)->post(route('admin.bots.credit-all'), ['amount' => 100]);

        $this->assertSame([600, 600, 600], User::query()->bots()->pluck('balance')->all());
    }

    public function test_bots_page_offers_adding_money_to_all_bots_and_counts_the_ones_that_cannot_bet(): void
    {
        BotSetting::current()->update(['min_bet_amount' => 100]);
        User::factory()->bot()->count(2)->create(['balance' => 50]);
        User::factory()->bot()->create(['balance' => 5000]);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.bots.index'))
            ->assertOk()
            ->assertSee('Add money to all bots')
            ->assertSee('+₹10,000')
            ->assertSee('2 of 3 bots have less than ₹100, the smallest bot bet');
    }

    public function test_adding_money_to_all_bots_says_how_many_were_credited_and_records_it_in_each_wallet(): void
    {
        User::factory()->bot()->count(2)->create(['balance' => 0]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.bots.credit-all'), ['amount' => 10000])
            ->assertSessionHas('status', 'Added ₹10,000 to each of the 2 bots.');

        $this->assertSame([10000, 10000], User::query()->bots()->pluck('balance')->all());
        $this->assertSame(2, WalletTransaction::query()->where('type', WalletTransactionType::AdminCredit)->count());
    }

    public function test_adding_money_to_all_bots_needs_a_positive_amount(): void
    {
        $bot = User::factory()->bot()->create(['balance' => 0]);

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.bots.credit-all'), ['amount' => 0])
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, $bot->fresh()->balance);
    }

    public function test_admin_picks_a_round_timer_from_the_allowed_options(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('admin.settings.update'), ['countdown_seconds' => 30])->assertSessionHasNoErrors();
        $this->assertSame(30, GameSetting::current()->countdown_seconds);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['countdown_seconds' => 45])
            ->assertSessionHasErrors(['countdown_seconds' => 'The selected round timer is invalid.']);
        $this->assertSame(30, GameSetting::current()->countdown_seconds);
    }

    public function test_bots_cannot_log_in(): void
    {
        $bot = User::factory()->bot()->create(['password' => 'known-password', 'mobile' => '9000000001']);

        $this->post(route('login.store'), ['mobile' => $bot->mobile, 'password' => 'known-password'])->assertSessionHasErrors('mobile');
        $this->post(route('login.otp.send'), ['mobile' => $bot->mobile])->assertSessionHasErrors('mobile');

        $this->assertGuest();
    }
}
