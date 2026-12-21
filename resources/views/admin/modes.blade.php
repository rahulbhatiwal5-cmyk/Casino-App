@use('App\Enums\ResultMode')

@php
    $inputClass = 'rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-sm';
    $modeCount = $gameModes->count();
    $randomEndsAt = $enabledModes->search(fn ($gameMode) => $gameMode->mode->strategy() === null);
@endphp

<x-admin.layout title="Modes">
    <div class="grid items-start gap-6 lg:grid-cols-3">
        <x-admin.card title="Result modes" class="lg:col-span-2">
            <form method="POST" action="{{ route('admin.modes.update') }}" class="flex flex-col gap-4">
                @csrf
                @method('PUT')

                <p class="text-sm text-stone-400">
                    Switch on as many modes as you like. Priority 1 is applied first; each lower mode only chooses among the results
                    the modes above it allow. Changes apply from the next dice roll.
                </p>

                @foreach ($gameModes as $gameMode)
                    @php($key = $gameMode->mode->value)
                    <div @class([
                        'flex flex-col gap-3 rounded-lg border p-4',
                        'border-amber-700/70 bg-amber-500/5' => old("modes.{$key}.is_enabled", $gameMode->is_enabled),
                        'border-stone-800' => ! old("modes.{$key}.is_enabled", $gameMode->is_enabled),
                    ])>
                        <div class="flex flex-wrap items-center gap-3">
                            <label class="flex flex-col gap-1 text-xs text-stone-400">
                                Priority
                                <select name="modes[{{ $key }}][priority]" aria-label="{{ $gameMode->mode->label() }} priority" class="{{ $inputClass }} w-20">
                                    @foreach (range(1, $modeCount) as $priority)
                                        <option value="{{ $priority }}" @selected((int) old("modes.{$key}.priority", $gameMode->priority) === $priority)>{{ $priority }}</option>
                                    @endforeach
                                </select>
                            </label>

                            <div class="flex-1">
                                <p class="font-semibold text-stone-100">{{ $gameMode->mode->label() }}</p>
                                <p class="text-sm text-stone-400">{{ $gameMode->mode->description() }}</p>
                            </div>

                            <label class="flex cursor-pointer items-center gap-2 text-sm">
                                <input type="hidden" name="modes[{{ $key }}][is_enabled]" value="0">
                                <input type="checkbox" name="modes[{{ $key }}][is_enabled]" value="1" @checked(old("modes.{$key}.is_enabled", $gameMode->is_enabled)) class="size-5 accent-amber-500">
                                On
                            </label>
                        </div>

                        @if ($gameMode->mode === ResultMode::NewPlayerWin)
                            <label class="flex flex-wrap items-center gap-2 text-sm text-stone-400">
                                Each new player wins their first
                                <input type="number" name="modes[{{ $key }}][winning_rounds]" value="{{ old("modes.{$key}.winning_rounds", $gameMode->setting('winning_rounds')) }}" min="1" max="{{ $maxWinningRounds }}" required aria-label="Winning rounds for new players" class="{{ $inputClass }} w-20">
                                rounds played.
                            </label>
                        @endif
                    </div>
                @endforeach

                <div>
                    <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save modes</button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card title="How a result is decided now">
            <ol class="flex flex-col gap-2 text-sm">
                <li class="rounded-md border border-stone-800 px-3 py-2">
                    <span class="text-stone-400">First:</span> dice you set by hand on the
                    <a href="{{ route('admin.control.show') }}" class="text-amber-300 hover:underline">Control</a> page.
                </li>

                @foreach ($enabledModes as $index => $gameMode)
                    <li @class([
                        'rounded-md border px-3 py-2',
                        'border-amber-700/70' => $randomEndsAt === false || $index <= $randomEndsAt,
                        'border-stone-800 text-stone-500 line-through' => $randomEndsAt !== false && $index > $randomEndsAt,
                    ])>
                        <span class="text-stone-400">{{ $index + 1 }}.</span> {{ $gameMode->mode->label() }}
                    </li>
                @endforeach

                @if ($randomEndsAt === false)
                    <li class="rounded-md border border-stone-800 px-3 py-2 text-stone-400">Then: a random pick from what is left (fair roll when no mode applies).</li>
                @endif
            </ol>

            @if ($randomEndsAt !== false && $randomEndsAt < $enabledModes->count() - 1)
                <p class="mt-3 text-xs text-amber-300/80">Modes below Random mode are crossed out: Random ends the selection, so they have no effect.</p>
            @endif

            <p class="mt-4 text-xs text-stone-500">
                Players are not told which rounds a mode shaped; the game page and Help page say that the admin can decide results. The dice are decided
                about 2 seconds before the countdown ends, so the roll animation stays the same with any mode on.
            </p>
        </x-admin.card>
    </div>
</x-admin.layout>
