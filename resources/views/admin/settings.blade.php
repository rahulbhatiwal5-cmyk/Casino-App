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
</x-admin.layout>
