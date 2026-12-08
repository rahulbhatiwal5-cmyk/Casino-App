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

            /* "Watch live game" button, lets guests see the game before signing up. */
            .watch-game-or {
                display: flex;
                align-items: center;
                gap: 10px;
                margin: 18px 0 12px;
                font-size: 12px;
                font-weight: 800;
                letter-spacing: 2px;
                color: var(--text-soft);
            }

            .watch-game-or::before, .watch-game-or::after {
                content: '';
                flex: 1;
                height: 1px;
                background: linear-gradient(90deg, transparent, var(--gold-2), transparent);
            }

            .btn-watch-game {
                position: relative;
                display: flex;
                align-items: center;
                gap: 12px;
                width: 100%;
                padding: 10px 14px 10px 10px;
                overflow: hidden;
                border: 2px solid var(--gold-2);
                border-radius: 16px;
                background: linear-gradient(120deg, #5b0f8a 0%, #b0127a 50%, #5b0f8a 100%);
                background-size: 200% 100%;
                box-shadow: 0 4px 0 #3a0657, 0 8px 22px rgba(0, 0, 0, .45), 0 0 18px rgba(214, 70, 255, .45);
                color: #fff;
                text-decoration: none;
                animation: watch-game-flow 5s ease-in-out infinite;
                transition: transform .1s, box-shadow .1s, filter .2s;
            }

            .btn-watch-game::after {
                content: '';
                position: absolute;
                inset: 0;
                background: linear-gradient(100deg, transparent 30%, rgba(255, 255, 255, .3) 50%, transparent 70%);
                transform: translateX(-120%);
                animation: bonus-shine 3.2s ease-in-out 1s infinite;
                pointer-events: none;
            }

            .btn-watch-game:hover { filter: brightness(1.1); }

            .btn-watch-game:active {
                transform: translateY(2px);
                box-shadow: 0 2px 0 #3a0657, 0 4px 14px rgba(0, 0, 0, .45), 0 0 18px rgba(214, 70, 255, .45);
            }

            .btn-watch-game:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }

            @keyframes watch-game-flow { 50% { background-position: 100% 0; } }

            .watch-game-play {
                position: relative;
                display: grid;
                place-items: center;
                flex: none;
                width: 46px;
                height: 46px;
                border-radius: 50%;
                background: radial-gradient(circle at 35% 30%, #fff6b8, #f8c740 55%, #c4810f);
                color: #5a0a5a;
                box-shadow: 0 0 12px rgba(255, 214, 92, .7);
            }

            .watch-game-play::before {
                content: '';
                position: absolute;
                inset: -4px;
                border: 2px solid rgba(255, 230, 120, .8);
                border-radius: 50%;
                animation: watch-game-ping 1.6s ease-out infinite;
            }

            .watch-game-play .icon { width: 22px; height: 22px; margin-left: 3px; }

            @keyframes watch-game-ping { to { transform: scale(1.45); opacity: 0; } }

            .watch-game-text { display: grid; flex: 1; line-height: 1.2; text-align: left; }

            .watch-game-title {
                font-family: 'Lilita One', 'Poppins', sans-serif;
                font-size: 21px;
                letter-spacing: .4px;
                text-shadow: 0 2px 2px rgba(0, 0, 0, .45);
            }

            .watch-game-note { font-size: 11.5px; color: #ffd9f4; }

            .watch-game-live {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                flex: none;
                padding: 4px 8px;
                border-radius: 999px;
                background: #e3262f;
                box-shadow: 0 0 10px rgba(255, 60, 60, .6);
                font-size: 11px;
                font-weight: 800;
                letter-spacing: 1px;
            }

            .watch-game-live::before {
                content: '';
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background: #fff;
                animation: watch-game-blink 1s steps(2, start) infinite;
            }

            @keyframes watch-game-blink { to { visibility: hidden; } }

            @media (prefers-reduced-motion: reduce) {
                .bonus-strip::after, .bonus-strip-icon,
                .btn-watch-game, .btn-watch-game::after,
                .watch-game-play::before, .watch-game-live::before { animation: none; }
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

    <p class="watch-game-or" aria-hidden="true">OR</p>

    <a href="{{ route('jhindi-mindi') }}" class="btn-watch-game">
        <span class="watch-game-play"><x-auth.icon name="play" /></span>
        <span class="watch-game-text">
            <span class="watch-game-title">Watch Live Game</span>
            <span class="watch-game-note">See how it works before you sign up</span>
        </span>
        <span class="watch-game-live">LIVE</span>
    </a>

    <p class="switch-link">
        Already have an account?<a href="{{ route('login') }}">Login</a>
    </p>
</x-auth.layout>
