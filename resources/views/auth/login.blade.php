<x-auth.layout title="Login" heading="Welcome Back" subtitle="Login to continue playing & win real rewards">
    <x-slot:styles>
        <style>
            .login-or {
                display: flex;
                align-items: center;
                gap: 10px;
                margin: 18px 0 12px;
                font-size: 12px;
                font-weight: 800;
                letter-spacing: 2px;
                color: var(--text-soft);
            }

            .login-or::before, .login-or::after {
                content: '';
                flex: 1;
                height: 1px;
                background: linear-gradient(90deg, transparent, var(--gold-2), transparent);
            }

            .btn-otp-login {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                width: 100%;
                height: 54px;
                border: 2px solid var(--gold-2);
                border-radius: 16px;
                background: linear-gradient(180deg, rgba(122, 14, 18, .6), rgba(64, 5, 8, .8));
                box-shadow: 0 0 12px rgba(255, 190, 60, .35);
                color: #ffe14d;
                font-family: 'Lilita One', 'Poppins', sans-serif;
                font-size: 22px;
                letter-spacing: .4px;
                text-decoration: none;
                transition: filter .2s, transform .1s;
            }

            .btn-otp-login .icon { width: 26px; height: 26px; }
            .btn-otp-login:hover { filter: brightness(1.15); }
            .btn-otp-login:active { transform: translateY(2px); }
            .btn-otp-login:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
        </style>
    </x-slot:styles>

    <form method="POST" action="{{ route('login.store') }}" class="auth-form">
        @csrf

        <x-auth.field icon="phone" name="mobile" type="tel" placeholder="Mobile Number" autocomplete="tel-national" inputmode="tel" required maxlength="20" autofocus />

        <x-auth.field icon="lock" name="password" type="password" placeholder="Password" autocomplete="current-password" required />

        <label class="remember">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>Remember me</span>
        </label>

        <button type="submit" class="btn-gold">
            <x-auth.icon name="log-in" />
            <span>Login</span>
        </button>
    </form>

    <p class="login-or" aria-hidden="true">OR</p>

    <a href="{{ route('login.otp') }}" class="btn-otp-login">
        <x-auth.icon name="hash" />
        <span>Login with OTP</span>
    </a>

    <p class="switch-link">
        Don't have an account?<a href="{{ route('register') }}">Register</a>
    </p>
</x-auth.layout>
