<?php

namespace Tests\Feature;

use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWithdrawalLimitsTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_change_the_withdrawal_limits(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.settings.withdrawal-limits.update'), ['min_withdrawal' => 1, 'max_withdrawal' => 5])
            ->assertForbidden();

        $this->assertSame(200, GameSetting::current()->min_withdrawal);
        $this->assertSame(50000, GameSetting::current()->max_withdrawal);
    }

    public function test_settings_page_shows_the_current_withdrawal_limits(): void
    {
        $this->withoutVite()->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Withdrawal limits')
            ->assertSee('name="min_withdrawal" value="200"', false)
            ->assertSee('name="max_withdrawal" value="50000"', false);
    }

    public function test_admin_can_set_the_minimum_and_maximum_withdrawal(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.withdrawal-limits.update'), ['min_withdrawal' => 500, 'max_withdrawal' => 10000])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status');

        $this->assertSame(500, GameSetting::current()->min_withdrawal);
        $this->assertSame(10000, GameSetting::current()->max_withdrawal);
    }

    public function test_maximum_cannot_be_below_the_minimum_and_both_must_be_positive(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.settings.withdrawal-limits.update'), ['min_withdrawal' => 1000, 'max_withdrawal' => 999])
            ->assertSessionHasErrors(['max_withdrawal' => 'The maximum withdrawal must be at least the minimum withdrawal.']);

        $this->actingAs($admin)
            ->put(route('admin.settings.withdrawal-limits.update'), ['min_withdrawal' => 0, 'max_withdrawal' => 'abc'])
            ->assertSessionHasErrors(['min_withdrawal', 'max_withdrawal']);

        $this->assertSame(200, GameSetting::current()->min_withdrawal);
        $this->assertSame(50000, GameSetting::current()->max_withdrawal);
    }

    public function test_players_withdrawals_follow_the_admins_limits(): void
    {
        GameSetting::current()->update(['min_withdrawal' => 500, 'max_withdrawal' => 800]);
        $player = User::factory()->withBalance(5000)->create();

        $this->actingAs($player)
            ->post(route('wallet.withdrawals.store'), ['amount' => 300, 'method' => 'upi', 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'The amount field must be between 500 and 800.']);

        $this->actingAs($player)
            ->post(route('wallet.withdrawals.store'), ['amount' => 900, 'method' => 'upi', 'upi_id' => 'me@demo'])
            ->assertSessionHasErrors(['amount' => 'The amount field must be between 500 and 800.']);

        $this->assertDatabaseCount('withdrawal_requests', 0);

        $this->actingAs($player)
            ->post(route('wallet.withdrawals.store'), ['amount' => 800, 'method' => 'upi', 'upi_id' => 'me@demo'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('withdrawal_requests', ['user_id' => $player->id, 'amount' => 800]);
    }

    public function test_withdraw_page_shows_the_admins_minimum(): void
    {
        GameSetting::current()->update(['min_withdrawal' => 500, 'max_withdrawal' => 800]);

        $this->withoutVite()->actingAs(User::factory()->withBalance(5000)->create())->get(route('wallet.withdrawals.create'))
            ->assertOk()
            ->assertSee('You can withdraw up to ₹800 · Min ₹500');
    }
}
