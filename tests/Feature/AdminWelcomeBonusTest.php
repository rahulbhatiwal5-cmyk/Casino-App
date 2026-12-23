<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminWelcomeBonusTest extends TestCase
{
    use RefreshDatabase;

    public function test_players_cannot_change_the_welcome_bonus(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('admin.settings.welcome-bonus.update'), ['welcome_bonus' => 5000])
            ->assertForbidden();

        $this->assertSame(20, GameSetting::current()->welcome_bonus);
    }

    public function test_settings_page_shows_the_current_welcome_bonus(): void
    {
        GameSetting::current()->update(['welcome_bonus' => 1500]);

        $this->withoutVite()->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Welcome bonus')
            ->assertSee('name="welcome_bonus" value="1500"', false)
            ->assertSee('Get <b>₹<span data-welcome-bonus-amount>1,500</span> FREE</b> on sign up!', false);
    }

    public function test_admin_can_raise_and_lower_the_welcome_bonus(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from(route('admin.settings.edit'))
            ->put(route('admin.settings.welcome-bonus.update'), ['welcome_bonus' => 100])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status', 'Welcome bonus set to ₹100. New players get it from their next sign up.');

        $this->assertSame(100, GameSetting::current()->welcome_bonus);

        $this->actingAs($admin)
            ->put(route('admin.settings.welcome-bonus.update'), ['welcome_bonus' => 0])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, GameSetting::current()->welcome_bonus);
    }

    public function test_welcome_bonus_must_be_a_whole_number_within_range(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([-1, 'abc', 12.5, 100001, null] as $invalidBonus) {
            $this->actingAs($admin)
                ->put(route('admin.settings.welcome-bonus.update'), ['welcome_bonus' => $invalidBonus])
                ->assertSessionHasErrors('welcome_bonus');
        }

        $this->assertSame(20, GameSetting::current()->welcome_bonus);
    }

    public function test_register_page_strip_and_new_players_follow_the_admins_bonus(): void
    {
        GameSetting::current()->update(['welcome_bonus' => 1500]);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Get <b>₹1,500 FREE</b> on sign up!', false)
            ->assertDontSee('₹20 FREE', false);

        $this->registerWithOtp([
            'name' => 'New Player',
            'country_code' => '+91',
            'mobile' => '9876543210',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ])->assertRedirect(route('jhindi-mindi'));

        $player = User::firstWhere('mobile', '9876543210');
        $this->assertSame(1500, $player->balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $player->id,
            'type' => WalletTransactionType::WelcomeBonus,
            'amount' => 1500,
        ]);
    }
}
