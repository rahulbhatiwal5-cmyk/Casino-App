@php
    $selectClass = 'w-full rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-sm';
    $canSetResult = $round->canHaveResultSet();
@endphp

<x-admin.layout title="Control">
    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div id="controlLive" data-live-url="{{ route('admin.control.live') }}" class="lg:col-span-2">
            @include('admin.partials.control-live')
        </div>

        <div class="flex flex-col gap-6">
            <x-admin.card title="House mode">
                <div class="flex flex-col gap-3 text-sm">
                    <p>
                        Status:
                        @if ($houseMode)
                            <span class="font-semibold text-emerald-300">On</span>
                        @else
                            <span class="font-semibold text-stone-400">Off</span>
                        @endif
                    </p>

                    <p class="text-stone-400">
                        While it is on, every round lands where real players win the least: symbols no real player bet on first,
                        then the ones with the smallest real bets. Bots' bets don't count. Dice you set by hand still win over house mode.
                    </p>

                    <form method="POST" action="{{ route('admin.control.house-mode.update') }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="house_mode" value="{{ $houseMode ? 0 : 1 }}">
                        <button type="submit" @class([
                            'w-full cursor-pointer rounded-md px-4 py-2 font-medium',
                            'bg-amber-500 text-stone-950 hover:bg-amber-400' => ! $houseMode,
                            'border border-stone-700 hover:bg-stone-800' => $houseMode,
                        ])>{{ $houseMode ? 'Turn house mode off' : 'Turn house mode on' }}</button>
                    </form>

                    <p class="text-xs text-stone-500">Players see these rounds as "Set by admin", like dice picked by hand.</p>
                </div>
            </x-admin.card>

            <x-admin.card title="Set result">
                @if ($canSetResult)
                    <form method="POST" action="{{ route('admin.control.result.update', $round) }}" class="flex flex-col gap-3 text-sm">
                        @csrf
                        @method('PUT')

                        <p class="text-stone-400">Pick the three dice for round #{{ $round->id }}. You can change this until the dice roll.</p>

                        @foreach (range(0, \App\Game\DiceRoller::DICE_COUNT - 1) as $dieIndex)
                            <label class="flex flex-col gap-1">
                                <span class="text-stone-400">Die {{ $dieIndex + 1 }}</span>
                                <select name="dice[{{ $dieIndex }}]" required class="{{ $selectClass }}">
                                    @foreach (\App\Enums\Symbol::cases() as $symbol)
                                        <option value="{{ $symbol->value }}" @selected(old("dice.{$dieIndex}", $round->admin_dice?->get($dieIndex)?->value) === $symbol->value)>{{ $symbol->label() }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endforeach

                        <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">
                            {{ $round->admin_dice ? 'Change result' : 'Set result' }}
                        </button>
                    </form>

                    @if ($round->admin_dice)
                        <form method="POST" action="{{ route('admin.control.result.destroy', $round) }}" class="mt-3">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full cursor-pointer rounded-md border border-stone-700 px-4 py-2 text-sm hover:bg-stone-800">Clear, roll randomly</button>
                        </form>
                    @endif
                @else
                    <p class="text-sm text-stone-400">Round #{{ $round->id }}'s dice are rolled. This page moves to the next round as soon as it opens.</p>
                @endif

                <p class="mt-4 text-xs text-stone-500">
                    Players see "Result set by admin" on this round's result and in the history, so the game stays honest about it.
                    Without a pick the dice roll randomly, or by house mode when it is on.
                </p>
            </x-admin.card>
        </div>
    </div>

    <script>
        (() => {
            const live = document.getElementById('controlLive');
            const pageRoundId = live.querySelector('[data-live-round]').dataset.liveRound;

            const refresh = async () => {
                try {
                    const response = await fetch(live.dataset.liveUrl, { headers: { Accept: 'text/html' } });
                    if (!response.ok) {
                        return;
                    }

                    const html = await response.text();
                    const nextRoundId = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-live-round]')?.dataset.liveRound;

                    if (nextRoundId && nextRoundId !== pageRoundId) {
                        window.location.reload();
                        return;
                    }

                    live.innerHTML = html;
                } catch {
                    /* Offline for a moment: keep the last numbers and try again on the next tick. */
                }
            };

            setInterval(refresh, 2000);
        })();
    </script>
</x-admin.layout>
