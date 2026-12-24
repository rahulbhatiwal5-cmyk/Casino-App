@php
    $inputClass = 'w-full rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-stone-50 focus:border-amber-500 focus:outline-none';
@endphp

<x-admin.layout title="Earn Money">
    <x-admin.card title="Invite rewards" class="max-w-2xl">
        <form method="POST" action="{{ route('admin.earn-money.update') }}" class="flex flex-col gap-5" data-earn-money-form>
            @csrf
            @method('PUT')

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="referral_signup_bonus" class="text-sm text-stone-400">Reward for every friend who registers (₹)</label>
                    <input id="referral_signup_bonus" type="number" name="referral_signup_bonus" value="{{ old('referral_signup_bonus', $settings->referral_signup_bonus) }}" min="0" max="{{ $highestSignupBonus }}" step="1" required inputmode="numeric"
                        class="{{ $inputClass }}" @error('referral_signup_bonus') aria-invalid="true" @enderror>
                    @error('referral_signup_bonus')
                        <p class="text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="referral_deposit_percent" class="text-sm text-stone-400">Reward from the friend's first deposit (%)</label>
                    <input id="referral_deposit_percent" type="number" name="referral_deposit_percent" value="{{ old('referral_deposit_percent', $settings->referral_deposit_percent) }}" min="0" max="{{ $highestDepositPercent }}" step="1" required inputmode="numeric"
                        class="{{ $inputClass }}" @error('referral_deposit_percent') aria-invalid="true" @enderror>
                    @error('referral_deposit_percent')
                        <p class="text-sm text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <p class="rounded-lg border border-amber-600/60 bg-amber-500/10 px-3 py-2 text-sm text-amber-200" aria-live="polite">
                Example: a friend registers and first adds ₹1,000 → the inviter earns ₹<span data-signup-example>{{ number_format($settings->referral_signup_bonus) }}</span>
                + ₹<span data-deposit-example>{{ number_format($settings->referralDepositBonusFor(1000)) }}</span>.
            </p>

            <p class="text-xs text-stone-500">
                The Earn Money and Help pages show the same values. A new registration reward applies from the next sign up, and a new percent to
                every first deposit approved from now on. Rewards already earned don't change. Set a value to 0 to turn that reward off.
            </p>

            <div>
                <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save rewards</button>
            </div>
        </form>

        <script>
            (() => {
                const form = document.querySelector('[data-earn-money-form]');
                const signupInput = form.querySelector('#referral_signup_bonus');
                const percentInput = form.querySelector('#referral_deposit_percent');
                const wholeNumber = (input) => Math.min(Number(input.max), Math.max(0, Math.floor(Number(input.value) || 0)));

                const showExample = () => {
                    form.querySelector('[data-signup-example]').textContent = wholeNumber(signupInput).toLocaleString('en-US');
                    form.querySelector('[data-deposit-example]').textContent = (wholeNumber(percentInput) * 10).toLocaleString('en-US');
                };

                form.addEventListener('input', showExample);
                showExample();
            })();
        </script>
    </x-admin.card>
</x-admin.layout>
