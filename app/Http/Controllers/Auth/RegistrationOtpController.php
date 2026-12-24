<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Enums\WalletTransactionType;
use App\Game\RegisterPlayer;
use App\Game\SmsOtp;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegistrationOtpController extends Controller
{
    /**
     * Ask for the OTP texted to the mobile number from the sign-up form.
     */
    public function show(Request $request, SmsOtp $smsOtp): View|RedirectResponse
    {
        $pendingRegistration = $request->session()->get(OtpPurpose::Register->sessionKey());

        if ($pendingRegistration === null) {
            return redirect()->route('register');
        }

        return view('auth.verify-otp', [
            'countryCode' => $pendingRegistration['country_code'],
            'mobile' => $pendingRegistration['mobile'],
            'secondsUntilResend' => $smsOtp->secondsUntilResend(OtpPurpose::Register, $pendingRegistration['country_code'], $pendingRegistration['mobile']),
            'verifyUrl' => route('register.otp.store'),
            'resendUrl' => route('register.otp.resend'),
            'changeNumberUrl' => route('register'),
        ]);
    }

    /**
     * Check the OTP, then create the account, sign the player in and send them to the game,
     * which opens the welcome bonus popup with the flashed amount.
     */
    public function store(VerifyOtpRequest $request, SmsOtp $smsOtp, RegisterPlayer $registerPlayer): RedirectResponse
    {
        $pendingRegistration = $request->session()->get(OtpPurpose::Register->sessionKey());

        if ($pendingRegistration === null) {
            return redirect()->route('register');
        }

        if (User::query()->where('mobile', $pendingRegistration['mobile'])->exists()) {
            $request->session()->forget(OtpPurpose::Register->sessionKey());

            return redirect()->route('register')->withErrors(['mobile' => 'This mobile number is already registered.']);
        }

        $otpVerification = $smsOtp->verify(OtpPurpose::Register, $pendingRegistration['country_code'], $pendingRegistration['mobile'], $request->validated('otp'));

        $user = DB::transaction(function () use ($smsOtp, $otpVerification, $pendingRegistration, $registerPlayer): User {
            $user = $registerPlayer->handle($pendingRegistration);
            $smsOtp->markUsed($otpVerification, $user->getKey());

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        $request->session()->forget(OtpPurpose::Register->sessionKey());
        $request->session()->regenerate();

        $welcomeBonus = (int) $user->walletTransactions()->where('type', WalletTransactionType::WelcomeBonus)->sum('amount');

        return redirect()->route('jhindi-mindi')->with('welcome_bonus', $welcomeBonus);
    }

    /**
     * Text a new OTP to the same mobile number once the cooldown is over.
     */
    public function resend(Request $request, SmsOtp $smsOtp): RedirectResponse
    {
        $pendingRegistration = $request->session()->get(OtpPurpose::Register->sessionKey());

        if ($pendingRegistration === null) {
            return redirect()->route('register');
        }

        $secondsUntilResend = $smsOtp->secondsUntilResend(OtpPurpose::Register, $pendingRegistration['country_code'], $pendingRegistration['mobile']);

        if ($secondsUntilResend > 0) {
            return back()->withErrors(['otp' => "Please wait {$secondsUntilResend} seconds before asking for a new OTP."]);
        }

        $smsOtp->send(OtpPurpose::Register, $pendingRegistration['country_code'], $pendingRegistration['mobile'], $request->ip());

        return back()->with('status', 'A new OTP was sent! Check your SMS messages.');
    }
}
