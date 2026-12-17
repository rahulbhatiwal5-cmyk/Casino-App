<?php

namespace Tests\Feature;

use App\Enums\OtpPurpose;
use App\Game\SmsOtp;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegistrationOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_sign_up_form_saves_a_hashed_otp_texts_it_and_asks_for_it_without_creating_the_account(): void
    {
        $this->fakeSmsSent();

        $response = $this->post(route('register.store'), $this->validPayload());

        $response->assertRedirect(route('register.otp'));
        $response->assertSessionHas('status', 'OTP sent! Check your SMS messages.');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        $texted = $this->lastTextedOtp();
        $this->assertMatchesRegularExpression('/^\d{4}$/', $texted);
        Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://sms.renflair.in/V1.php?')
            && str_contains($request->url(), 'API=test-renflair-key')
            && str_contains($request->url(), 'PHONE=9876543210')
            && str_contains($request->url(), "OTP={$texted}"));

        $otpVerification = OtpVerification::sole();
        $this->assertSame('+91', $otpVerification->country_code);
        $this->assertSame('9876543210', $otpVerification->mobile);
        $this->assertSame(OtpPurpose::Register, $otpVerification->purpose);
        $this->assertNotSame($texted, $otpVerification->code);
        $this->assertTrue(Hash::check($texted, $otpVerification->code));
        $this->assertNull($otpVerification->user_id);
        $this->assertNull($otpVerification->verified_at);

        $pendingRegistration = session(OtpPurpose::Register->sessionKey());
        $this->assertSame('Rahul Kumar', $pendingRegistration['name']);
        $this->assertTrue(Hash::check('Secret@123', $pendingRegistration['password']));
    }

    public function test_otp_page_shows_the_masked_number_it_was_sent_to(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());

        $this->get(route('register.otp'))
            ->assertOk()
            ->assertSee('Sent to <b>+91 ••••••3210</b>', false)
            ->assertSee('OTP sent! Check your SMS messages.')
            ->assertSee('name="otp"', false)
            ->assertSee('Resend OTP in 60s')
            ->assertDontSee('9876543210');
    }

    public function test_otp_page_sends_guests_without_a_pending_sign_up_back_to_the_form(): void
    {
        $this->get(route('register.otp'))->assertRedirect(route('register'));
        $this->post(route('register.otp.store'), ['otp' => '1234'])->assertRedirect(route('register'));
        $this->post(route('register.otp.resend'))->assertRedirect(route('register'));
    }

    public function test_right_otp_creates_the_account_links_the_otp_to_it_and_signs_the_player_in(): void
    {
        $response = $this->registerWithOtp($this->validPayload());

        $response->assertRedirect(route('jhindi-mindi'));
        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('Secret@123', $user->password));

        $otpVerification = OtpVerification::sole();
        $this->assertTrue($otpVerification->user->is($user));
        $this->assertNotNull($otpVerification->verified_at);
        $this->assertSame(1, $otpVerification->attempts);
        $this->assertFalse(session()->has(OtpPurpose::Register->sessionKey()));
    }

    public function test_wrong_otp_counts_the_try_and_creates_no_account(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());

        $response = $this->from(route('register.otp'))->post(route('register.otp.store'), ['otp' => $this->wrongOtp()]);

        $response->assertRedirect(route('register.otp'));
        $response->assertSessionHasErrors(['otp' => 'Wrong OTP. 4 tries left.']);
        $this->assertSame(1, OtpVerification::sole()->attempts);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_otp_stops_working_after_five_wrong_tries(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());

        foreach (range(1, OtpVerification::MAX_ATTEMPTS) as $try) {
            $this->post(route('register.otp.store'), ['otp' => $this->wrongOtp()]);
        }

        $this->post(route('register.otp.store'), ['otp' => $this->lastTextedOtp()])
            ->assertSessionHasErrors(['otp' => 'Too many wrong tries. Please tap Resend OTP.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_expired_otp_is_rejected(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());

        $this->travel(SmsOtp::LIFETIME_MINUTES)->minutes();
        $this->travel(1)->seconds();

        $this->post(route('register.otp.store'), ['otp' => $this->lastTextedOtp()])
            ->assertSessionHasErrors(['otp' => 'This OTP has expired. Please tap Resend OTP.']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_otp_must_be_four_digits(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());

        $this->post(route('register.otp.store'), ['otp' => '12'])
            ->assertSessionHasErrors(['otp' => 'The OTP field must be 4 digits.']);
        $this->assertSame(0, OtpVerification::sole()->attempts);
    }

    public function test_resend_waits_for_the_cooldown_then_only_the_newest_otp_works(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());
        $firstOtp = $this->lastTextedOtp();

        $this->from(route('register.otp'))->post(route('register.otp.resend'))
            ->assertSessionHasErrors(['otp' => 'Please wait 60 seconds before asking for a new OTP.']);
        Http::assertSentCount(1);

        $this->travel(SmsOtp::RESEND_COOLDOWN_SECONDS)->seconds();

        $this->from(route('register.otp'))->post(route('register.otp.resend'))
            ->assertRedirect(route('register.otp'))
            ->assertSessionHas('status', 'A new OTP was sent! Check your SMS messages.');
        Http::assertSentCount(2);
        $this->assertDatabaseCount('otp_verifications', 2);

        $secondOtp = $this->lastTextedOtp();
        if ($firstOtp !== $secondOtp) {
            $this->post(route('register.otp.store'), ['otp' => $firstOtp])->assertSessionHasErrors('otp');
        }

        $this->post(route('register.otp.store'), ['otp' => $secondOtp])->assertRedirect(route('jhindi-mindi'));
        $this->assertSame(1, User::sole()->otpVerifications()->count());
    }

    public function test_submitting_the_form_again_during_the_cooldown_reuses_the_otp_already_sent(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());

        $this->post(route('register.store'), $this->validPayload(['name' => 'Rahul K']))
            ->assertRedirect(route('register.otp'))
            ->assertSessionHas('status', 'An OTP was already sent to this number. Enter it below.');

        Http::assertSentCount(1);
        $this->post(route('register.otp.store'), ['otp' => $this->lastTextedOtp()])->assertRedirect(route('jhindi-mindi'));
        $this->assertSame('Rahul K', User::sole()->name);
    }

    public function test_one_number_gets_at_most_five_otps_an_hour(): void
    {
        $this->fakeSmsSent();
        OtpVerification::factory()->count(SmsOtp::MAX_SENDS_PER_HOUR)->create([
            'mobile' => '9876543210',
            'created_at' => now()->subMinutes(10),
        ]);

        $this->post(route('register.store'), $this->validPayload())
            ->assertRedirect(route('register.otp'))
            ->assertSessionHasErrors(['otp' => 'Too many OTPs were sent to this number. Please try again in an hour.']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('otp_verifications', SmsOtp::MAX_SENDS_PER_HOUR);
    }

    public function test_failed_sms_shows_an_error_and_does_not_keep_the_otp(): void
    {
        Http::fake(['sms.renflair.in/*' => Http::response(['status' => 'FAILED', 'message' => 'Invalid API key'], 200)]);

        $this->post(route('register.store'), $this->validPayload())
            ->assertRedirect(route('register.otp'))
            ->assertSessionHasErrors(['otp' => 'We could not send the OTP right now. Please tap Resend OTP in a minute.']);

        $this->assertDatabaseCount('otp_verifications', 0);
        $this->get(route('register.otp'))->assertOk()->assertSee('Resend OTP');
    }

    public function test_sms_server_error_is_treated_as_not_sent(): void
    {
        Http::fake(['sms.renflair.in/*' => Http::response('Server error', 500)]);

        $this->post(route('register.store'), $this->validPayload())
            ->assertSessionHasErrors(['otp' => 'We could not send the OTP right now. Please tap Resend OTP in a minute.']);

        $this->assertDatabaseCount('otp_verifications', 0);
    }

    public function test_number_registered_by_someone_else_while_waiting_sends_the_player_back_to_the_form(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());
        User::factory()->create(['mobile' => '9876543210']);

        $this->post(route('register.otp.store'), ['otp' => $this->lastTextedOtp()])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['mobile' => 'This mobile number is already registered.']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_change_number_link_refills_the_form_with_the_pending_details(): void
    {
        $this->fakeSmsSent();
        $this->post(route('register.store'), $this->validPayload());

        $this->get(route('register.otp'))->assertSee('href="'.route('register').'"', false);
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('value="Rahul Kumar"', false)
            ->assertSee('value="9876543210"', false);
    }

    /**
     * A 4-digit code that is not the one just texted.
     */
    private function wrongOtp(): string
    {
        return $this->lastTextedOtp() === '1111' ? '2222' : '1111';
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
