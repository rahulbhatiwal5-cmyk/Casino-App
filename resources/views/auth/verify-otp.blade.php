<x-auth.layout title="Verify OTP" heading="Verify OTP" subtitle="Enter the 4-digit code we sent by SMS">
    <x-slot:styles>
        <style>
            .otp-sent-to { margin: -8px 0 16px; text-align: center; font-size: 15px; color: #fff; }
            .otp-sent-to b { color: var(--gold-2); letter-spacing: 1px; white-space: nowrap; }

            .otp-status {
                margin: -4px 0 14px;
                padding: 10px 14px;
                border: 1.5px solid #7ee07e;
                border-radius: 12px;
                background: rgba(31, 107, 42, .55);
                text-align: center;
                font-size: 14px;
                color: #e3ffe0;
            }

            .field input[name="otp"] { font-size: 22px; letter-spacing: 10px; }
            .field input[name="otp"]::placeholder { font-size: 16px; letter-spacing: normal; }

            .otp-resend { display: flex; justify-content: center; margin-top: 16px; }

            .btn-resend {
                padding: 8px 14px;
                border: 0;
                background: transparent;
                color: #ffe14d;
                font: inherit;
                font-size: 16px;
                font-weight: 800;
                text-decoration: underline;
                text-underline-offset: 4px;
                cursor: pointer;
            }

            .btn-resend:disabled { color: var(--text-soft); text-decoration: none; cursor: default; }
            .btn-resend:focus-visible { outline: 2px solid #ffe14d; outline-offset: 3px; border-radius: 4px; }
        </style>
    </x-slot:styles>

    <p class="otp-sent-to">Sent to <b>{{ $countryCode }} {{ Str::mask($mobile, '•', 0, -4) }}</b></p>

    @if (session('status'))
        <p class="otp-status" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ $verifyUrl }}" class="auth-form">
        @csrf

        <x-auth.field icon="lock" name="otp" placeholder="Enter OTP" autocomplete="one-time-code" inputmode="numeric" maxlength="4" required autofocus data-digits-only />

        <button type="submit" class="btn-gold">
            <x-auth.icon name="log-in" />
            <span>Verify &amp; Play</span>
        </button>
    </form>

    <form method="POST" action="{{ $resendUrl }}" class="otp-resend">
        @csrf

        <button type="submit" class="btn-resend" data-resend-in="{{ $secondsUntilResend }}" @disabled($secondsUntilResend > 0)>
            {{ $secondsUntilResend > 0 ? "Resend OTP in {$secondsUntilResend}s" : 'Resend OTP' }}
        </button>
    </form>

    <p class="switch-link">
        Wrong number?<a href="{{ $changeNumberUrl }}">Change it</a>
    </p>

    <script>
        document.querySelectorAll('[data-resend-in]').forEach((resendButton) => {
            let secondsLeft = Number(resendButton.dataset.resendIn);

            if (secondsLeft <= 0) {
                return;
            }

            const countdown = setInterval(() => {
                secondsLeft -= 1;

                if (secondsLeft > 0) {
                    resendButton.textContent = `Resend OTP in ${secondsLeft}s`;

                    return;
                }

                clearInterval(countdown);
                resendButton.textContent = 'Resend OTP';
                resendButton.disabled = false;
            }, 1000);
        });
    </script>
</x-auth.layout>
