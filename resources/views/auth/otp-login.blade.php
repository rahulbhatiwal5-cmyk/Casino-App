<x-auth.layout title="Login with OTP" heading="Login with OTP" subtitle="We'll text a 4-digit code to your mobile number">
    <form method="POST" action="{{ route('login.otp.send') }}" class="auth-form">
        @csrf

        <x-auth.field icon="phone" name="mobile" type="tel" placeholder="Registered Mobile Number" autocomplete="tel-national" inputmode="tel" required maxlength="20" autofocus />

        <button type="submit" class="btn-gold">
            <x-auth.icon name="hash" />
            <span>Send OTP</span>
        </button>
    </form>

    <p class="switch-link">
        Have a password?<a href="{{ route('login') }}">Login</a>
    </p>

    <p class="switch-link">
        Don't have an account?<a href="{{ route('register') }}">Register</a>
    </p>
</x-auth.layout>
