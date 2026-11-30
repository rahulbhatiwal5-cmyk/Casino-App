<x-auth.layout title="Create Account" heading="Create Account" subtitle="Register to start playing & win real rewards">
    <x-slot:styles>
        <style>
            .invite-note { margin: -4px 0 4px; font-size: 13px; text-align: center; color: var(--text-soft); }
            .invite-note b { color: var(--gold-2); }

            /* Welcome bonus strip, just above the form. */
            .bonus-strip {
                position: relative;
                display: flex;
                align-items: center;
                gap: 12px;
                margin: -6px 0 16px;
                padding: 10px 14px;
                overflow: hidden;
                border: 1.5px solid #ffd76a;
                border-radius: 14px;
                background: linear-gradient(100deg, #1f6b2a 0%, #2f9a3a 45%, #1f6b2a 100%);
                box-shadow: 0 0 16px rgba(120, 255, 120, .35), inset 0 1px 0 rgba(255, 255, 255, .25);
            }

            .bonus-strip::after {
                content: '';
                position: absolute;
                inset: 0;
                background: linear-gradient(100deg, transparent 30%, rgba(255, 255, 255, .35) 50%, transparent 70%);
                transform: translateX(-120%);
                animation: bonus-shine 2.8s ease-in-out infinite;
                pointer-events: none;
            }

            @keyframes bonus-shine { 60%, 100% { transform: translateX(120%); } }

            .bonus-strip-icon {
                display: grid;
                place-items: center;
                flex: none;
                width: 42px;
                height: 42px;
                border-radius: 50%;
                background: radial-gradient(circle at 35% 30%, #fff6b8, #f8c740 55%, #c4810f);
                color: #5a2a00;
                box-shadow: 0 0 10px rgba(255, 214, 92, .7);
                animation: bonus-bounce 1.4s ease-in-out infinite;
            }

            .bonus-strip-icon svg { width: 24px; height: 24px; }

            @keyframes bonus-bounce { 50% { transform: translateY(-3px) rotate(-6deg); } }

            .bonus-strip-text { display: grid; line-height: 1.25; }
            .bonus-strip-title { font-size: 16px; font-weight: 800; color: #fff; text-shadow: 0 1px 2px rgba(0, 0, 0, .45); }
            .bonus-strip-title b { color: #fff6b8; font-size: 19px; }
            .bonus-strip-note { font-size: 11.5px; color: #e3ffe0; }

            @media (prefers-reduced-motion: reduce) {
                .bonus-strip::after, .bonus-strip-icon { animation: none; }
            }
        </style>
    </x-slot:styles>

    @if ($welcomeBonus > 0)
        <div class="bonus-strip" role="note">
            <span class="bonus-strip-icon"><x-auth.icon name="gift" /></span>
            <span class="bonus-strip-text">
                <span class="bonus-strip-title">Get <b>₹{{ number_format($welcomeBonus) }} FREE</b> on sign up!</span>
                <span class="bonus-strip-note">Demo coins added to your wallet as soon as you register</span>
            </span>
        </div>
    @endif

    <form method="POST" action="{{ route('register.store') }}" class="auth-form">
        @csrf

        <x-auth.field icon="user" name="name" placeholder="Full Name" autocomplete="name" required maxlength="255" autofocus />

        <x-auth.field icon="phone" name="mobile" type="tel" placeholder="Mobile Number" autocomplete="tel-national" inputmode="numeric" maxlength="15" required data-digits-only>
            <x-slot:prefix>
                <span class="field-divider"></span>
                <label for="country_code" class="sr-only">Country code</label>
                <span class="dial-code">
                    <select id="country_code" name="country_code" class="dial-select" autocomplete="tel-country-code">
                        @foreach ($countryCodes as $countryCode => $countryName)
                            <option value="{{ $countryCode }}" title="{{ $countryName }}" @selected(old('country_code', '+91') === $countryCode)>{{ $countryCode }}</option>
                        @endforeach
                    </select>
                    <x-auth.icon name="chevron-down" class="icon dial-chevron" />
                </span>
                <span class="field-divider"></span>
            </x-slot:prefix>
        </x-auth.field>
        @error('country_code')
            <p class="field-error">{{ $message }}</p>
        @enderror

        <x-auth.field icon="mail" name="email" type="email" placeholder="Email Address" autocomplete="email" required maxlength="255" />

        <x-auth.field icon="lock" name="password" type="password" placeholder="Password" autocomplete="new-password" required />

        <x-auth.field icon="lock" name="password_confirmation" type="password" placeholder="Confirm Password" autocomplete="new-password" required />

        <x-auth.field icon="gift" name="referral_code" placeholder="Invite Code (optional)" :value="$inviteCode" maxlength="12" autocomplete="off" autocapitalize="characters" spellcheck="false" />
        @if ($inviter)
            <p class="invite-note">Invited by <b>{{ $inviter->name }}</b></p>
        @endif

        <button type="submit" class="btn-gold">
            <x-auth.icon name="user-plus" />
            <span>Register</span>
        </button>
    </form>

    <p class="switch-link">
        Already have an account?<a href="{{ route('login') }}">Login</a>
    </p>
</x-auth.layout>
