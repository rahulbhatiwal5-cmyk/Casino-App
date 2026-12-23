<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\DepositRequest;
use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWageringPercentTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_change_the_wagering_percent(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.settings.wagering.update'), ['wagering_percent' => 0])
            ->assertForbidden();

        $this->assertSame(50, GameSetting::current()->wagering_percent);
    }

    public function test_settings_page_shows_the_current_wagering_percent(): void
    {
        GameSetting::current()->update(['wagering_percent' => 150]);

        $this->withoutVite()->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('name="wagering_percent" value="150"', false)
            ->assertSee('<span data-wagering-example>1,500</span>', false);
    }

    public function test_wagering_percent_must_be_a_whole_number_within_range(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([-1, 'abc', 12.5, 1001, null] as $invalidPercent) {
            $this->actingAs($admin)
                ->put(route('admin.settings.wagering.update'), ['wagering_percent' => $invalidPercent])
                ->assertSessionHasErrors('wagering_percent');
        }

        $this->assertSame(50, GameSetting::current()->wagering_percent);
    }

    public function test_deposits_approved_after_the_change_use_the_new_percent(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->withWagering(20)->create();
        $depositRequest = DepositRequest::factory()->for($player)->create(['amount' => 1000, 'coupon_code' => 'BONUS55', 'bonus_amount' => 55]);

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.wagering.update'), ['wagering_percent' => 150])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'Wagering set to 150%. It applies to every deposit approved from now on.');

        $this->assertSame(20, $player->fresh()->wagering_remaining);

        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $this->assertSame(20 + 1583, $player->fresh()->wagering_remaining);
    }

    public function test_zero_percent_adds_no_wagering_and_hides_the_rule_from_players(): void
    {
        $admin = User::factory()->admin()->create();
        $player = User::factory()->create();
        $depositRequest = DepositRequest::factory()->for($player)->create(['amount' => 1000]);

        $this->actingAs($admin)
            ->put(route('admin.settings.wagering.update'), ['wagering_percent' => 0])
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('admin.deposits.approve', $depositRequest));

        $this->assertSame(0, $player->fresh()->wagering_remaining);
        $this->actingAs($player)->get(route('wallet.deposits.create'))->assertOk()->assertDontSee('data-wagering-percent=', false);
        $this->actingAs($player)->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 1000]))->assertOk()->assertDontSee('to unlock withdraw');
        $this->actingAs($player)->get(route('help'))->assertOk()->assertSee('Wagering is off right now');
    }

    public function test_player_pages_follow_the_admins_percent(): void
    {
        GameSetting::current()->update(['wagering_percent' => 120]);
        Coupon::factory()->create(['code' => 'BONUS200', 'min_amount' => 1000, 'bonus_amount' => 200]);
        $player = User::factory()->withWagering(75)->create();

        $this->actingAs($player)->get(route('wallet.deposits.create'))
            ->assertOk()
            ->assertSee('data-wagering-percent="120"', false);
        $this->actingAs($player)->get(route('wallet.deposits.create', ['step' => 'pay', 'amount' => 1000, 'coupon' => 'BONUS200']))
            ->assertOk()
            ->assertSee('Bet ₹1,440 (120%) to unlock withdraw');
        $this->actingAs($player)->get(route('wallet'))->assertOk()->assertSee('Bet 120% of money added');
        $this->actingAs($player)->get(route('help'))->assertOk()->assertSee('you must bet 120% of it');
    }
}
