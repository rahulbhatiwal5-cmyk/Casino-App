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
