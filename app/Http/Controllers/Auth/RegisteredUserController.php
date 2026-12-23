<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Game\SmsOtp;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\GameSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Show the registration page, pre-filling the invite code from an invite link (?ref=CODE)
     * and the details of a sign-up still waiting for its OTP.
     */
    public function create(Request $request): View
    {
        $pendingRegistration = $request->session()->get(OtpPurpose::Register->sessionKey(), []);
        $inviteCode = strtoupper(trim((string) $request->query('ref', $pendingRegistration['referral_code'] ?? '')));

        return view('auth.register', [
            'countryCodes' => RegisterRequest::COUNTRY_CODES,
            'pendingRegistration' => $pendingRegistration,
            'inviteCode' => $inviteCode,
            'inviter' => $inviteCode === '' ? null : User::query()->players()->firstWhere('referral_code', $inviteCode),
            'welcomeBonus' => GameSetting::current()->welcome_bonus,
        ]);
    }

    /**
     * Keep the sign-up details in the session, text an OTP to the mobile number and ask for it.
     *
     * The account is only created once the OTP is verified, see RegistrationOtpController.
     */
    public function store(RegisterRequest $request, SmsOtp $smsOtp): RedirectResponse
    {
        $countryCode = $request->validated('country_code');
        $mobile = $request->validated('mobile');

        $request->session()->put(OtpPurpose::Register->sessionKey(), [
            'name' => $request->validated('name'),
            'country_code' => $countryCode,
            'mobile' => $mobile,
            'password' => Hash::make($request->validated('password')),
            'referral_code' => $request->validated('referral_code'),
        ]);

        /* An OTP sent to this number moments ago is still valid: reuse it instead of texting again. */
        if ($smsOtp->secondsUntilResend(OtpPurpose::Register, $countryCode, $mobile) > 0) {
            return redirect()->route('register.otp')->with('status', 'An OTP was already sent to this number. Enter it below.');
        }

        try {
            $smsOtp->send(OtpPurpose::Register, $countryCode, $mobile, $request->ip());
        } catch (ValidationException $exception) {
            return redirect()->route('register.otp')->withErrors($exception->errors());
        }

        return redirect()->route('register.otp')->with('status', 'OTP sent! Check your SMS messages.');
    }
}
