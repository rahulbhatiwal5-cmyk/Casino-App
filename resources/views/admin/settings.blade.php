<x-admin.layout title="Game Settings">
    <x-admin.card title="Round timer" class="max-w-2xl">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')

            <fieldset class="grid gap-3 sm:grid-cols-3">
                <legend class="mb-3 text-sm text-stone-400">How long the countdown runs each round</legend>

                @foreach ($countdownOptions as $countdownOption)
                    <label class="flex cursor-pointer flex-col items-center gap-1 rounded-lg border border-stone-700 p-4 has-checked:border-amber-500 has-checked:bg-amber-500/10">
                        <input type="radio" name="countdown_seconds" value="{{ $countdownOption }}" @checked(old('countdown_seconds', $settings->countdown_seconds) == $countdownOption) class="sr-only">
                        <span class="text-2xl font-semibold text-stone-50">{{ $countdownOption }}s</span>
                        <span class="text-xs text-stone-400">Betting open {{ $countdownOption - $timing['betting_lock'] }}s</span>
                    </label>
                @endforeach
            </fieldset>

            <p class="text-xs text-stone-500">
                Bets close in the last {{ $timing['betting_lock'] }} seconds. At 0 the dice hop and land ({{ $timing['hop'] }}s),
                the result stays on screen for {{ $timing['result'] }}s, then the next round starts. A new timer applies from the next round.
            </p>

            <div>
                <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save timer</button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Withdrawal limits" class="max-w-2xl">
        <form method="POST" action="{{ route('admin.settings.withdrawal-limits.update') }}" class="flex flex-col gap-5">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                @foreach (['min_withdrawal' => 'Minimum withdrawal (₹)', 'max_withdrawal' => 'Maximum withdrawal (₹)'] as $limitField => $limitLabel)
                    <div class="flex flex-col gap-1.5">
                        <label for="{{ $limitField }}" class="text-sm text-stone-400">{{ $limitLabel }}</label>
                        <input id="{{ $limitField }}" type="number" name="{{ $limitField }}" value="{{ old($limitField, $settings->{$limitField}) }}" min="1" max="{{ $highestWithdrawalLimit }}" step="1" required inputmode="numeric"
                            class="rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-stone-50 focus:border-amber-500 focus:outline-none" @error($limitField) aria-invalid="true" @enderror>
                        @error($limitField)
                            <p class="text-sm text-red-400">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>

            <p class="text-xs text-stone-500">
                Players can ask to withdraw any amount between these two limits in one request. New limits apply right away; withdrawals already waiting for review are not changed.
            </p>

            <div>
                <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save limits</button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Welcome bonus" class="max-w-2xl">
        <form method="POST" action="{{ route('admin.settings.welcome-bonus.update') }}" class="flex flex-col gap-5" data-welcome-bonus-form>
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-1.5 sm:max-w-xs">
                <label for="welcome_bonus" class="text-sm text-stone-400">Free coins on sign up (₹)</label>
                <div class="flex items-stretch">
                    <button type="button" data-welcome-bonus-step="-10" aria-label="Decrease by 10" class="cursor-pointer rounded-l-md border border-stone-700 bg-stone-800 px-3 text-lg text-stone-100 hover:bg-stone-700">−</button>
                    <input id="welcome_bonus" type="number" name="welcome_bonus" value="{{ old('welcome_bonus', $settings->welcome_bonus) }}" min="0" max="{{ $highestWelcomeBonus }}" step="1" required inputmode="numeric"
                        class="w-full min-w-0 border-y border-stone-700 bg-stone-950 px-3 py-2 text-center text-stone-50 focus:border-amber-500 focus:outline-none" @error('welcome_bonus') aria-invalid="true" @enderror>
                    <button type="button" data-welcome-bonus-step="10" aria-label="Increase by 10" class="cursor-pointer rounded-r-md border border-stone-700 bg-stone-800 px-3 text-lg text-stone-100 hover:bg-stone-700">+</button>
                </div>
                @error('welcome_bonus')
                    <p class="text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-col gap-1.5">
                <span class="text-sm text-stone-400">Register page preview</span>
                <p data-welcome-bonus-preview-on @class(['rounded-lg border border-amber-600/60 bg-amber-500/10 px-3 py-2 text-sm text-amber-200', 'hidden' => $settings->welcome_bonus <= 0])>
                    Get <b>₹<span data-welcome-bonus-amount>{{ number_format($settings->welcome_bonus) }}</span> FREE</b> on sign up!
                </p>
                <p data-welcome-bonus-preview-off @class(['rounded-lg border border-dashed border-stone-700 px-3 py-2 text-sm text-stone-500', 'hidden' => $settings->welcome_bonus > 0])>
                    Bonus off: the strip is hidden and new players start with ₹0.
                </p>
            </div>

            <p class="text-xs text-stone-500">
                Every new player gets this many demo coins the moment they register, and the strip on the register page shows the same amount.
                Set it to 0 to turn the bonus off. The change applies to the next sign up; players who already joined keep what they got.
            </p>

            <div>
                <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save bonus</button>
            </div>
        </form>

        <script>
            (() => {
                const form = document.querySelector('[data-welcome-bonus-form]');
                const input = form.querySelector('#welcome_bonus');
                const previewOn = form.querySelector('[data-welcome-bonus-preview-on]');
                const previewOff = form.querySelector('[data-welcome-bonus-preview-off]');
                const amount = form.querySelector('[data-welcome-bonus-amount]');
                const highest = Number(input.max);

                const showPreview = () => {
                    const value = Math.max(0, Math.floor(Number(input.value) || 0));
                    amount.textContent = value.toLocaleString('en-US');
                    previewOn.classList.toggle('hidden', value <= 0);
                    previewOff.classList.toggle('hidden', value > 0);
                };

                form.querySelectorAll('[data-welcome-bonus-step]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const next = (Math.floor(Number(input.value) || 0)) + Number(button.dataset.welcomeBonusStep);
                        input.value = Math.min(highest, Math.max(0, next));
                        showPreview();
                    });
                });

                input.addEventListener('input', showPreview);
                showPreview();
            })();
        </script>
    </x-admin.card>

    <x-admin.card title="Wagering" class="max-w-2xl">
        <form method="POST" action="{{ route('admin.settings.wagering.update') }}" class="flex flex-col gap-5" data-wagering-form>
            @csrf
            @method('PUT')

            <div class="flex flex-col gap-1.5 sm:max-w-xs">
                <label for="wagering_percent" class="text-sm text-stone-400">Bet needed before withdrawal (% of money added)</label>
                <div class="flex items-stretch">
                    <button type="button" data-wagering-step="-10" aria-label="Decrease by 10%" class="cursor-pointer rounded-l-md border border-stone-700 bg-stone-800 px-3 text-lg text-stone-100 hover:bg-stone-700">−</button>
                    <input id="wagering_percent" type="number" name="wagering_percent" value="{{ old('wagering_percent', $settings->wagering_percent) }}" min="0" max="{{ $highestWageringPercent }}" step="1" required inputmode="numeric"
                        class="w-full min-w-0 border-y border-stone-700 bg-stone-950 px-3 py-2 text-center text-stone-50 focus:border-amber-500 focus:outline-none" @error('wagering_percent') aria-invalid="true" @enderror>
                    <button type="button" data-wagering-step="10" aria-label="Increase by 10%" class="cursor-pointer rounded-r-md border border-stone-700 bg-stone-800 px-3 text-lg text-stone-100 hover:bg-stone-700">+</button>
                </div>
                @error('wagering_percent')
                    <p class="text-sm text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap gap-2" role="group" aria-label="Quick percents">
                @foreach ([0, 50, 100, 200, 300] as $quickPercent)
                    <button type="button" data-wagering-quick="{{ $quickPercent }}" aria-pressed="false" class="cursor-pointer rounded-full border border-stone-700 px-3 py-1 text-sm text-stone-300 hover:text-stone-50 aria-pressed:border-amber-500 aria-pressed:bg-amber-500/15 aria-pressed:text-amber-300">{{ $quickPercent === 0 ? 'Off' : $quickPercent.'%' }}</button>
                @endforeach
            </div>

            <p class="rounded-lg border border-amber-600/60 bg-amber-500/10 px-3 py-2 text-sm text-amber-200" aria-live="polite">
                Example: player adds ₹1,000 → must bet <b>₹<span data-wagering-example>{{ number_format($settings->wageringFor(1000)) }}</span></b> before withdrawing.
            </p>

            <p class="text-xs text-stone-500">
                The percent is taken of the money added plus its coupon bonus when you approve the request, so requests still waiting use the new percent too.
                Every bet lowers the player's wagering. Set it to 0 to turn wagering off. Wagering players already have is not changed; edit it on the player's own page.
            </p>

            <div>
                <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save wagering</button>
            </div>
        </form>

        <script>
            (() => {
                const form = document.querySelector('[data-wagering-form]');
                const input = form.querySelector('#wagering_percent');
                const example = form.querySelector('[data-wagering-example]');
                const quickButtons = form.querySelectorAll('[data-wagering-quick]');
                const highest = Number(input.max);
                const currentPercent = () => Math.min(highest, Math.max(0, Math.floor(Number(input.value) || 0)));

                const showExample = () => {
                    example.textContent = Math.ceil(1000 * currentPercent() / 100).toLocaleString('en-US');
                    quickButtons.forEach((button) => {
                        button.setAttribute('aria-pressed', String(input.value !== '' && Number(button.dataset.wageringQuick) === Number(input.value)));
                    });
                };

                const setPercent = (percent) => {
                    input.value = Math.min(highest, Math.max(0, percent));
                    showExample();
                };

                form.querySelectorAll('[data-wagering-step]').forEach((button) => {
                    button.addEventListener('click', () => setPercent(currentPercent() + Number(button.dataset.wageringStep)));
                });
                quickButtons.forEach((button) => {
                    button.addEventListener('click', () => setPercent(Number(button.dataset.wageringQuick)));
                });

                input.addEventListener('input', showExample);
                showExample();
            })();
        </script>
    </x-admin.card>

    <x-admin.card title="Deposit QR code (demo)" class="max-w-2xl">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-start">
            <div class="flex shrink-0 flex-col items-center gap-2">
                @if ($depositQrUrl)
                    <img src="{{ $depositQrUrl }}" width="160" height="160" alt="Current demo QR picture" class="size-40 rounded-lg bg-white">
                    <span class="text-xs text-stone-400">Shown on the wallet page</span>
                @else
                    <div class="flex size-40 items-center justify-center rounded-lg border border-dashed border-stone-700 px-3 text-center text-xs text-stone-500">No image yet. Players see the built-in fake pattern.</div>
                @endif
            </div>

            <div class="flex flex-1 flex-col gap-4">
                <p class="rounded-lg border border-amber-700/60 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">
                    Demo only: a red <b>DEMO</b> band is drawn across the middle of the image before it is saved, so the QR can't be scanned.
                    The original is never stored, so nobody can scan it to pay.
                </p>

                <form method="POST" action="{{ route('admin.settings.deposit-qr.update') }}" enctype="multipart/form-data" class="flex flex-col gap-3">
                    @csrf
                    <label for="qr_image" class="text-sm text-stone-400">QR image (PNG, JPG or WebP, up to 4 MB)</label>
                    <input id="qr_image" type="file" name="qr_image" accept="image/png,image/jpeg,image/webp" required class="text-sm text-stone-300 file:mr-3 file:cursor-pointer file:rounded-md file:border-0 file:bg-stone-800 file:px-3 file:py-2 file:text-stone-100 hover:file:bg-stone-700">
                    <div>
                        <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">{{ $depositQrUrl ? 'Replace image' : 'Upload image' }}</button>
                    </div>
                </form>

                @if ($depositQrUrl)
                    <form method="POST" action="{{ route('admin.settings.deposit-qr.destroy') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="cursor-pointer text-sm text-red-400 hover:text-red-300">Remove image</button>
                    </form>
                @endif
            </div>
        </div>
    </x-admin.card>
</x-admin.layout>
