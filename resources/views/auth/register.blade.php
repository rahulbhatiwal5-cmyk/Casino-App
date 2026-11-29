<x-auth.layout title="Create Account" heading="Create Account" subtitle="Register to start playing & win real rewards">
    <x-slot:styles>
        <style>
            .invite-note { margin: -4px 0 4px; font-size: 13px; text-align: center; color: var(--text-soft); }
            .invite-note b { color: var(--gold-2); }
        </style>
    </x-slot:styles>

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
