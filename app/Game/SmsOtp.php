<?php

namespace App\Game;

use App\Enums\OtpPurpose;
use App\Models\OtpVerification;
use Illuminate\Validation\ValidationException;

/**
 * Sends and checks the SMS OTPs used to sign up and to log in without a password.
 *
 * Every OTP is saved (hashed) in otp_verifications before the SMS goes out, and only the
 * newest unverified one for the number and purpose can be used.
 */
class SmsOtp
{
    /**
     * How long an OTP can be used.
     */
    public const LIFETIME_MINUTES = 5;

    /**
     * How long a player waits before asking for another OTP.
     */
    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * OTPs one mobile number can be sent in an hour for one purpose, so nobody can run up the SMS bill.
     */
    public const MAX_SENDS_PER_HOUR = 5;

    public function __construct(private RenflairSms $sms) {}

    /**
     * Seconds left before another OTP can be sent to this number, 0 when it can be sent now.
     */
    public function secondsUntilResend(OtpPurpose $purpose, string $countryCode, string $mobile): int
    {
        $lastSentAt = OtpVerification::query()
            ->forMobile($countryCode, $mobile, $purpose)
            ->latest('id')
            ->value('created_at');

        if ($lastSentAt === null) {
            return 0;
        }

        $resendAt = $lastSentAt->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        return $resendAt->isFuture() ? (int) ceil(now()->diffInSeconds($resendAt)) : 0;
    }

    /**
     * Generate a new OTP, save it, then text it to the player.
     *
     * @throws ValidationException when the number hit its hourly limit or the SMS could not be sent.
     */
    public function send(OtpPurpose $purpose, string $countryCode, string $mobile, ?string $ipAddress): void
    {
        $sentInLastHour = OtpVerification::query()
            ->forMobile($countryCode, $mobile, $purpose)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($sentInLastHour >= self::MAX_SENDS_PER_HOUR) {
            throw ValidationException::withMessages([
                'otp' => 'Too many OTPs were sent to this number. Please try again in an hour.',
            ]);
        }

        $code = (string) random_int(1000, 9999);

        $otpVerification = OtpVerification::query()->create([
            'country_code' => $countryCode,
            'mobile' => $mobile,
            'purpose' => $purpose,
            'code' => $code,
            'expires_at' => now()->addMinutes(self::LIFETIME_MINUTES),
            'ip_address' => $ipAddress,
        ]);

        if (! $this->sms->sendOtp($mobile, $code)) {
            /* Never delivered, so it must not count toward the cooldown or the hourly limit. */
            $otpVerification->delete();

            throw ValidationException::withMessages([
                'otp' => 'We could not send the OTP right now. Please tap Resend OTP in a minute.',
            ]);
        }
    }

    /**
     * Check the typed code against the newest OTP sent to this number, counting the guess.
     *
     * @throws ValidationException when there is no usable OTP or the code is wrong.
     */
    public function verify(OtpPurpose $purpose, string $countryCode, string $mobile, string $typedCode): OtpVerification
    {
        $otpVerification = OtpVerification::query()
            ->forMobile($countryCode, $mobile, $purpose)
            ->unverified()
            ->latest('id')
            ->first();

        if ($otpVerification === null || $otpVerification->isExpired()) {
            throw ValidationException::withMessages(['otp' => 'This OTP has expired. Please tap Resend OTP.']);
        }

        if ($otpVerification->hasNoAttemptsLeft()) {
            throw ValidationException::withMessages(['otp' => 'Too many wrong tries. Please tap Resend OTP.']);
        }

        $otpVerification->increment('attempts');

        if (! $otpVerification->matches($typedCode)) {
            $triesLeft = OtpVerification::MAX_ATTEMPTS - $otpVerification->attempts;

            throw ValidationException::withMessages([
                'otp' => $triesLeft > 0
                    ? "Wrong OTP. {$triesLeft} ".str('try')->plural($triesLeft).' left.'
                    : 'Too many wrong tries. Please tap Resend OTP.',
            ]);
        }

        return $otpVerification;
    }

    /**
     * Mark the OTP used by this player, failing if another request used it first.
     *
     * Must run inside a database transaction.
     *
     * @throws ValidationException when the OTP was already used.
     */
    public function markUsed(OtpVerification $otpVerification, int $userId): void
    {
        /* Lock the OTP so two submits at once can't both use it. */
        $unusedOtp = OtpVerification::query()->whereKey($otpVerification->getKey())->unverified()->lockForUpdate()->first();

        if ($unusedOtp === null) {
            throw ValidationException::withMessages(['otp' => 'This OTP was already used.']);
        }

        $unusedOtp->update(['user_id' => $userId, 'verified_at' => now()]);
    }
}
