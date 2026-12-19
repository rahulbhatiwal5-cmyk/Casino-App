<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Game\SmsOtp;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\SendLoginOtpRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Log in without a password: the player types their mobile number, then the OTP texted to it.
 */
class OtpLoginController extends Controller
{
    /**
     * Ask for the mobile number to text the OTP to.
     */
    public function create(): View
    {
        return view('auth.otp-login');
    }

    /**
     * Text an OTP to the player's mobile number and ask for it.
     */
    public function store(SendLoginOtpRequest $request, SmsOtp $smsOtp): RedirectResponse
    {
        $player = $request->player();

        $request->session()->put(OtpPurpose::Login->sessionKey(), $player->getKey());

        /* An OTP sent to this number moments ago is still valid: reuse it instead of texting again. */
        if ($smsOtp->secondsUntilResend(OtpPurpose::Login, $player->country_code, $player->mobile) > 0) {
            return redirect()->route('login.otp.code')->with('status', 'An OTP was already sent to this number. Enter it below.');
        }

        try {
            $smsOtp->send(OtpPurpose::Login, $player->country_code, $player->mobile, $request->ip());
        } catch (ValidationException $exception) {
            return redirect()->route('login.otp.code')->withErrors($exception->errors());
        }

        return redirect()->route('login.otp.code')->with('status', 'OTP sent! Check your SMS messages.');
    }

    /**
     * Ask for the OTP texted to the player.
     */
    public function show(Request $request, SmsOtp $smsOtp): View|RedirectResponse
    {
        $player = $this->pendingPlayer($request);

        if ($player === null) {
            return redirect()->route('login.otp');
        }

        return view('auth.verify-otp', [
            'countryCode' => $player->country_code,
            'mobile' => $player->mobile,
            'secondsUntilResend' => $smsOtp->secondsUntilResend(OtpPurpose::Login, $player->country_code, $player->mobile),
            'verifyUrl' => route('login.otp.verify'),
            'resendUrl' => route('login.otp.resend'),
            'changeNumberUrl' => route('login.otp'),
        ]);
    }

    /**
     * Check the OTP, then sign the player in and send them to the game.
     */
    public function verify(VerifyOtpRequest $request, SmsOtp $smsOtp): RedirectResponse
    {
        $player = $this->pendingPlayer($request);

        if ($player === null) {
            return redirect()->route('login.otp');
        }

        $otpVerification = $smsOtp->verify(OtpPurpose::Login, $player->country_code, $player->mobile, $request->validated('otp'));

        DB::transaction(fn () => $smsOtp->markUsed($otpVerification, $player->getKey()));

        Auth::login($player);

        $request->session()->forget(OtpPurpose::Login->sessionKey());
        $request->session()->regenerate();

        return redirect()->intended(route('jhindi-mindi', absolute: false));
    }

    /**
     * Text a new OTP to the same mobile number once the cooldown is over.
     */
    public function resend(Request $request, SmsOtp $smsOtp): RedirectResponse
    {
        $player = $this->pendingPlayer($request);

        if ($player === null) {
            return redirect()->route('login.otp');
        }

        $secondsUntilResend = $smsOtp->secondsUntilResend(OtpPurpose::Login, $player->country_code, $player->mobile);

        if ($secondsUntilResend > 0) {
            return back()->withErrors(['otp' => "Please wait {$secondsUntilResend} seconds before asking for a new OTP."]);
        }

        $smsOtp->send(OtpPurpose::Login, $player->country_code, $player->mobile, $request->ip());

        return back()->with('status', 'A new OTP was sent! Check your SMS messages.');
    }

    /**
     * The player waiting for their login OTP, or null when none is (or they became a bot or were blocked).
     */
    private function pendingPlayer(Request $request): ?User
    {
        $playerId = $request->session()->get(OtpPurpose::Login->sessionKey());

        return $playerId === null ? null : User::query()->players()->active()->find($playerId);
    }
}
