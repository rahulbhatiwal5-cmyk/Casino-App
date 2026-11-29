<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_form_and_register_link(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSeeInOrder(['Jhindi Mindi', 'Welcome Back'], false);
        $response->assertSeeInOrder(['name="login"', 'name="password"', 'name="remember"'], false);
        $response->assertSee('href="'.route('register').'"', false);
    }

    public function test_player_signs_in_with_email_in_any_letter_case(): void
    {
        $user = User::factory()->create(['email' => 'rahul@example.com']);

        $response = $this->post(route('login.store'), ['login' => 'Rahul@Example.com', 'password' => 'password']);

        $response->assertRedirect(route('jhindi-mindi'));
        $this->assertAuthenticatedAs($user);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function mobileLoginFormats(): array
    {
        return [
            'plain digits' => ['9876543210'],
            'with dial code and spaces' => ['+91 98765 43210'],
            'with dashes' => ['98765-43210'],
        ];
    }

    #[DataProvider('mobileLoginFormats')]
    public function test_player_signs_in_with_mobile_number(string $login): void
    {
        $user = User::factory()->create(['country_code' => '+91', 'mobile' => '9876543210']);

        $response = $this->post(route('login.store'), ['login' => $login, 'password' => 'password']);

        $response->assertRedirect(route('jhindi-mindi'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected_with_credentials_error(): void
    {
        User::factory()->create(['email' => 'rahul@example.com']);

        $response = $this->from(route('login'))->post(route('login.store'), ['login' => 'rahul@example.com', 'password' => 'wrong-password']);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors(['login' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_empty_login_reports_both_required_fields(): void
    {
        $response = $this->post(route('login.store'), []);

        $response->assertSessionHasErrors([
            'login' => 'The mobile number or email field is required.',
            'password' => 'The password field is required.',
        ]);
        $this->assertGuest();
    }

    public function test_remember_me_stores_a_remember_token(): void
    {
        $user = User::factory()->create(['remember_token' => null]);

        $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password', 'remember' => '1']);

        $this->assertNotNull($user->fresh()->remember_token);
    }

    public function test_locks_out_after_five_failed_attempts_even_with_correct_password(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['login' => $user->email, 'password' => 'wrong-password']);
        }

        $response = $this->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);

        $response->assertSessionHasErrors('login');
        $this->assertStringStartsWith('Too many login attempts.', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_signed_in_player_is_redirected_from_login_page_to_game(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('login'));

        $response->assertRedirect(route('jhindi-mindi'));
    }

    public function test_logout_signs_player_out_and_redirects_to_login(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('logout'));

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_guest_cannot_log_out_and_is_sent_to_login(): void
    {
        $response = $this->post(route('logout'));

        $response->assertRedirect(route('login'));
    }

    public function test_game_menu_shows_logout_button_only_to_signed_in_players(): void
    {
        $this->withoutVite()->get(route('jhindi-mindi'))->assertDontSee('class="menu-item is-logout"', false);

        $this->withoutVite()
            ->actingAs(User::factory()->create())
            ->get(route('jhindi-mindi'))
            ->assertSee('class="menu-item is-logout"', false);
    }
}
