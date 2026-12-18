<?php

namespace App\Enums;

/**
 * What an SMS OTP was sent for.
 */
enum OtpPurpose: string
{
    case Register = 'register';
    case Login = 'login';

    /**
     * Session key holding the details of the sign-up or login waiting for this kind of OTP.
     */
    public function sessionKey(): string
    {
        return match ($this) {
            self::Register => 'pending_registration',
            self::Login => 'pending_otp_login',
        };
    }
}
