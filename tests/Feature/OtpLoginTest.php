<?php

namespace Tests\Feature;

use App\Enums\OtpPurpose;
use App\Game\SmsOtp;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OtpLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_login_page_asks_for_the_mobile_number(): void
    {
        $this->get(route('login.otp'))
            ->assertOk()
            ->assertSeeInOrder(['Login with OTP', 'name="mobile"', 'Send OTP', 'href="'.route('login').'"', 'href="'.route('register').'"'], false);
    }

    public function test_registered_number_gets_an_otp_by_sms(): void
    {
        $player = User::factory()->create(['country_code' => '+91', 'mobile' => '9876543210']);
        $this->fakeSmsSent();

        $response = $this->post(route('login.otp.send'), ['mobile' => '+91 98765-43210']);

        $response->assertRedirect(route('login.otp.code'));
        $response->assertSessionHas('status', 'OTP sent! Check your SMS messages.');
        $this->assertGuest();
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), 'PHONE=9876543210'));

        $otpVerification = OtpVerification::sole();
        $this->assertSame(OtpPurpose::Login, $otpVerification->purpose);
        $this->assertSame('9876543210', $otpVerification->mobile);
        $this->assertSame($player->id, session(OtpPurpose::Login->sessionKey()));

        $this->get(route('login.otp.code'))
            ->assertOk()
            ->assertSee('Sent to <b>+91 ••••••3210</b>', false)
            ->assertSee('action="'.route('login.otp.verify').'"', false)
            ->assertSee('action="'.route('login.otp.resend').'"', false)
            ->assertSee('href="'.route('login.otp').'"', false);
    }

    public function test_right_otp_signs_the_player_in_and_sends_them_to_the_game(): void
    {
        $player = User::factory()->create(['mobile' => '9876543210']);
        $this->fakeSmsSent();
        $this->post(route('login.otp.send'), ['mobile' => '9876543210']);

        $response = $this->post(route('login.otp.verify'), ['otp' => $this->lastTextedOtp()]);

        $response->assertRedirect(route('jhindi-mindi'));
        $this->assertAuthenticatedAs($player);
        $this->assertFalse(session()->has(OtpPurpose::Login->sessionKey()));

        $otpVerification = OtpVerification::sole();
        $this->assertTrue($otpVerification->user->is($player));
        $this->assertNotNull($otpVerification->verified_at);
    }

    public function test_wrong_otp_does_not_sign_in(): void
    {
        User::factory()->create(['mobile' => '9876543210']);
        $this->fakeSmsSent();
        $this->post(route('login.otp.send'), ['mobile' => '9876543210']);
        $wrongOtp = $this->lastTextedOtp() === '1111' ? '2222' : '1111';

        $this->from(route('login.otp.code'))->post(route('login.otp.verify'), ['otp' => $wrongOtp])
            ->assertRedirect(route('login.otp.code'))
            ->assertSessionHasErrors(['otp' => 'Wrong OTP. 4 tries left.']);

        $this->assertGuest();
    }

    public function test_a_sign_up_otp_cannot_be_used_to_log_in(): void
    {
        User::factory()->create(['country_code' => '+91', 'mobile' => '9876543210']);
        OtpVerification::factory()->create(['mobile' => '9876543210', 'purpose' => OtpPurpose::Register, 'code' => '4321']);
        $this->fakeSmsSent();
        $this->post(route('login.otp.send'), ['mobile' => '9876543210']);

        if ($this->lastTextedOtp() !== '4321') {
            $this->post(route('login.otp.verify'), ['otp' => '4321'])->assertSessionHasErrors('otp');
            $this->assertGuest();
        }

        $this->post(route('login.otp.verify'), ['otp' => $this->lastTextedOtp()])->assertRedirect(route('jhindi-mindi'));
    }

    public function test_unknown_number_is_told_to_register_and_no_sms_is_sent(): void
    {
        $this->fakeSmsSent();

        $this->post(route('login.otp.send'), ['mobile' => '9876543210'])
            ->assertSessionHasErrors(['mobile' => 'No account uses this mobile number. Please register first.']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('otp_verifications', 0);
    }

    public function test_mobile_number_is_required(): void
    {
        $this->post(route('login.otp.send'), [])
            ->assertSessionHasErrors(['mobile' => 'The mobile number field is required.']);
    }

    public function test_resend_waits_for_the_cooldown(): void
    {
        User::factory()->create(['mobile' => '9876543210']);
        $this->fakeSmsSent();
        $this->post(route('login.otp.send'), ['mobile' => '9876543210']);

        $this->from(route('login.otp.code'))->post(route('login.otp.resend'))
            ->assertSessionHasErrors(['otp' => 'Please wait 60 seconds before asking for a new OTP.']);
        Http::assertSentCount(1);

        $this->travel(SmsOtp::RESEND_COOLDOWN_SECONDS)->seconds();

        $this->from(route('login.otp.code'))->post(route('login.otp.resend'))
            ->assertSessionHas('status', 'A new OTP was sent! Check your SMS messages.');
        Http::assertSentCount(2);

        $this->post(route('login.otp.verify'), ['otp' => $this->lastTextedOtp()])->assertRedirect(route('jhindi-mindi'));
    }

    public function test_otp_pages_send_guests_without_a_pending_login_back_to_the_number_form(): void
    {
        $this->get(route('login.otp.code'))->assertRedirect(route('login.otp'));
        $this->post(route('login.otp.verify'), ['otp' => '1234'])->assertRedirect(route('login.otp'));
        $this->post(route('login.otp.resend'))->assertRedirect(route('login.otp'));
    }

    public function test_signed_in_player_is_sent_from_otp_login_to_the_game(): void
    {
        $this->actingAs(User::factory()->create())->get(route('login.otp'))->assertRedirect(route('jhindi-mindi'));
    }
}
