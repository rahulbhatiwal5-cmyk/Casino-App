<?php

namespace Tests\Feature;

use App\Enums\WalletTransactionType;
use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_renders_every_form_field(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSeeInOrder(['Jhindi Mindi', 'Create Account', 'Register to start playing &amp; win real rewards'], false);
        $response->assertSeeInOrder([
            'name="name"',
            'name="country_code"',
            'name="mobile"',
            'name="password"',
            'name="password_confirmation"',
            '<span>Next</span>',
        ], false);
        $response->assertDontSee('name="email"', false);
        $response->assertSee('<option value="+91" title="India" selected>', false);
        $response->assertSee('href="'.route('login').'"', false);
    }

    public function test_valid_registration_with_the_texted_otp_creates_player_signs_them_in_and_redirects_to_game(): void
    {
        $response = $this->registerWithOtp($this->validPayload(['mobile' => '98765 43210']));

        $response->assertRedirect(route('jhindi-mindi'));

        $user = User::firstWhere('mobile', '9876543210');
        $this->assertNotNull($user);
        $this->assertSame('Rahul Kumar', $user->name);
        $this->assertSame('+91', $user->country_code);
        $this->assertNull($user->email);
        $this->assertTrue(Hash::check('Secret@123', $user->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_new_player_gets_twenty_free_coins_on_sign_up(): void
    {
        $this->registerWithOtp($this->validPayload())->assertRedirect(route('jhindi-mindi'));

        $user = User::firstWhere('mobile', '9876543210');
        $this->assertSame(20, $user->balance);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $user->id,
            'type' => WalletTransactionType::WelcomeBonus,
            'amount' => 20,
            'balance_after' => 20,
        ]);
    }

    public function test_register_page_advertises_the_welcome_bonus(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSeeInOrder(['class="bonus-strip"', 'Get <b>₹20 FREE</b> on sign up!', 'Demo coins added to your wallet as soon as you register', '<form'], false);
    }

    public function test_register_page_links_guests_to_watch_the_live_game(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSeeInOrder(['</form>', 'href="'.route('jhindi-mindi').'" class="btn-watch-game"', 'Watch Live Game', route('login')], false);

        $this->get(route('jhindi-mindi'))->assertOk();
    }

    public function test_new_player_sees_the_welcome_bonus_popup_once_on_the_game_page(): void
    {
        GameSetting::current()->update(['welcome_bonus' => 1500]);
        $this->withoutVite()->registerWithOtp($this->validPayload())->assertRedirect(route('jhindi-mindi'));

        $this->get(route('jhindi-mindi'))
            ->assertOk()
            ->assertSee('data-welcome-bonus-ok', false)
            ->assertSeeInOrder(['You got a welcome bonus of', '₹1,500', 'Demo coins only. No real money.']);

        $this->get(route('jhindi-mindi'))->assertOk()->assertDontSee('data-welcome-bonus-ok', false);
    }

    public function test_no_welcome_bonus_popup_when_the_bonus_is_off(): void
    {
        GameSetting::current()->update(['welcome_bonus' => 0]);
        $this->withoutVite()->registerWithOtp($this->validPayload())->assertRedirect(route('jhindi-mindi'));

        $this->get(route('jhindi-mindi'))->assertOk()->assertDontSee('data-welcome-bonus-ok', false);
    }

    public function test_welcome_bonus_can_be_turned_off(): void
    {
        GameSetting::current()->update(['welcome_bonus' => 0]);

        $this->get(route('register'))->assertDontSee('class="bonus-strip"', false);
        $this->registerWithOtp($this->validPayload())->assertRedirect(route('jhindi-mindi'));

        $this->assertSame(0, User::firstWhere('mobile', '9876543210')->balance);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_empty_registration_reports_every_required_field(): void
    {
        $response = $this->from(route('register'))->post(route('register.store'), []);

        $response->assertRedirect(route('register'));
        $response->assertSessionHasErrors([
            'name' => 'The full name field is required.',
            'country_code' => 'The country code field is required.',
            'mobile' => 'The mobile number field is required.',
            'password' => 'The password field is required.',
        ]);
        $this->assertGuest();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidIndianMobileNumbers(): array
    {
        return [
            'starts with 5' => ['5876543210'],
            'nine digits' => ['987654321'],
            'eleven digits' => ['98765432101'],
        ];
    }

    #[DataProvider('invalidIndianMobileNumbers')]
    public function test_rejects_invalid_indian_mobile_number(string $mobile): void
    {
        $response = $this->post(route('register.store'), $this->validPayload(['mobile' => $mobile]));

        $response->assertSessionHasErrors(['mobile' => 'Enter a valid 10-digit Indian mobile number.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_accepts_non_indian_mobile_number_with_its_own_length(): void
    {
        $response = $this->registerWithOtp($this->validPayload([
            'country_code' => '+977',
            'mobile' => '98012345',
        ]));

        $response->assertRedirect(route('jhindi-mindi'));
        $this->assertDatabaseHas('users', ['country_code' => '+977', 'mobile' => '98012345']);
    }

    public function test_rejects_unsupported_country_code(): void
    {
        $response = $this->post(route('register.store'), $this->validPayload(['country_code' => '+999']));

        $response->assertSessionHasErrors(['country_code' => 'The selected country code is invalid.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_rejects_mobile_number_that_is_already_registered(): void
    {
        User::factory()->create(['mobile' => '9876543210']);

        $response = $this->post(route('register.store'), $this->validPayload(['mobile' => '9876543210']));

        $response->assertSessionHasErrors(['mobile' => 'This mobile number is already registered.']);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_rejects_password_that_does_not_match_confirmation(): void
    {
        $response = $this->post(route('register.store'), $this->validPayload(['password_confirmation' => 'Different@123']));

        $response->assertSessionHasErrors(['password' => 'The password field confirmation does not match.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_rejects_password_shorter_than_eight_characters(): void
    {
        $response = $this->post(route('register.store'), $this->validPayload([
            'password' => 'short',
            'password_confirmation' => 'short',
        ]));

        $response->assertSessionHasErrors(['password' => 'The password field must be at least 8 characters.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_signed_in_player_is_redirected_from_register_page_to_game(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('register'));

        $response->assertRedirect(route('jhindi-mindi'));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Rahul Kumar',
            'country_code' => '+91',
            'mobile' => '9876543210',
            'password' => 'Secret@123',
            'password_confirmation' => 'Secret@123',
        ], $overrides);
    }
}
