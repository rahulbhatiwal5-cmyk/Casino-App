@use('App\Http\Controllers\Admin\PresetResultController')

@php
    $selectClass = 'w-full rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-sm';
    $currentRoundRunning = now()->lessThan($currentRound->ends_at);
    $diceLabels = fn ($dice) => $dice->map->label()->implode(' · ');
    $startsAbout = fn (int $roundNumber): ?string => $currentRoundRunning
        ? $currentRound->ends_at->copy()->addSeconds(($roundNumber - $currentRound->id - 1) * $roundLength)->format('d M, h:i:s A')
        : null;
@endphp

<x-admin.layout title="Preset results">
    <p class="rounded-lg border border-amber-700/60 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">
        Save dice for future rounds ahead of time: for a particular round number, or in a queue. Every new round takes the preset set
        for its number, otherwise the first one in the queue, as if you had set its dice on the Control page, so it wins over every mode.
        There is no limit on how many rounds you set. Players are not told which rounds were preset; the game page and Help page say that the admin can decide results.
    </p>

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-admin.stat label="Current round" :value="'#'.$currentRound->id" :href="route('admin.control.show')" />
        <x-admin.stat label="Set for particular rounds" :value="number_format($scheduledPresetResults->count())" />
        <x-admin.stat label="Presets in queue" :value="number_format($waitingCount)" />
        <x-admin.stat label="Queue runs out after" :value="$queueEndsAtRound === null ? '—' : '≈ Round #'.$queueEndsAtRound" />
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6">
            <x-admin.card title="Set a particular round">
                <form method="POST" action="{{ route('admin.presets.schedule') }}" class="flex flex-col gap-3 text-sm">
                    @csrf

                    <label class="flex flex-col gap-1">
                        <span class="text-stone-400">Round number (#{{ $latestRoundNumber + 1 }} or later)</span>
                        <input type="number" name="round_number" value="{{ old('round_number', $latestRoundNumber + 1) }}" min="{{ $latestRoundNumber + 1 }}" required class="{{ $selectClass }}">
                    </label>

                    @foreach (range(0, \App\Game\DiceRoller::DICE_COUNT - 1) as $dieIndex)
                        <label class="flex flex-col gap-1">
                            <span class="text-stone-400">Die {{ $dieIndex + 1 }}</span>
                            <select name="dice[{{ $dieIndex }}]" required class="{{ $selectClass }}">
                                @foreach (\App\Enums\Symbol::cases() as $symbol)
                                    <option value="{{ $symbol->value }}" @selected(old("dice.{$dieIndex}") === $symbol->value)>{{ $symbol->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach

                    <label class="flex flex-col gap-1">
                        <span class="text-stone-400">Same dice for this many rounds from that number (1–{{ $maxCopies }})</span>
                        <input type="number" name="copies" value="1" min="1" max="{{ $maxCopies }}" required class="{{ $selectClass }}">
                    </label>

                    <p class="text-xs text-stone-500">A round that already has its own preset gets these dice instead. The queue skips these rounds.</p>

                    <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save for this round</button>
                </form>
            </x-admin.card>

            <x-admin.card title="Add to queue">
                <form method="POST" action="{{ route('admin.presets.store') }}" class="flex flex-col gap-3 text-sm">
                    @csrf

                    @foreach (range(0, \App\Game\DiceRoller::DICE_COUNT - 1) as $dieIndex)
                        <label class="flex flex-col gap-1">
                            <span class="text-stone-400">Die {{ $dieIndex + 1 }}</span>
                            <select name="dice[{{ $dieIndex }}]" required class="{{ $selectClass }}">
                                @foreach (\App\Enums\Symbol::cases() as $symbol)
                                    <option value="{{ $symbol->value }}" @selected(old("dice.{$dieIndex}") === $symbol->value)>{{ $symbol->label() }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach

                    <label class="flex flex-col gap-1">
                        <span class="text-stone-400">For how many rounds in a row (1–{{ $maxCopies }})</span>
                        <input type="number" name="copies" value="{{ old('copies', 1) }}" min="1" max="{{ $maxCopies }}" required class="{{ $selectClass }}">
                    </label>

                    <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Add to queue</button>
                </form>
            </x-admin.card>

            <x-admin.card title="Add many at once">
                <form method="POST" action="{{ route('admin.presets.bulk-store') }}" class="flex flex-col gap-3 text-sm">
                    @csrf
                    <label class="flex flex-col gap-1">
                        <span class="text-stone-400">One round per line, three symbols separated by commas (up to {{ number_format($maxBulkLines) }} lines).</span>
                        <textarea name="lines" rows="7" required placeholder="Chidi, Taj, Lal Paan&#10;Hukum, Hukum, Flag&#10;Eent, Taj, Taj" class="{{ $selectClass }} font-mono">{{ old('lines') }}</textarea>
                    </label>
                    <p class="text-xs text-stone-500">Symbols: {{ collect(\App\Enums\Symbol::cases())->map->label()->implode(', ') }}.</p>
                    <button type="submit" class="cursor-pointer rounded-md bg-stone-700 px-4 py-2 hover:bg-stone-600">Add all to queue</button>
                </form>
            </x-admin.card>
        </div>

        <x-admin.card title="Queue" class="lg:col-span-2">
            @if ($waitingCount > 0)
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                    <p class="text-stone-400">
                        Round numbers and times are estimates: if the game pauses (nobody playing), the next round starts later, but the order stays the same.
                    </p>
                    <form method="POST" action="{{ route('admin.presets.clear') }}" onsubmit="return confirm('Remove every queued preset?')">
                        @csrf
                        @method('DELETE')
                        <input type="hidden" name="which" value="{{ PresetResultController::CLEAR_QUEUE }}">
                        <button type="submit" class="cursor-pointer rounded-md border border-red-800 px-3 py-1.5 text-red-300 hover:bg-red-950">Clear queue</button>
                    </form>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-stone-400">
                        <tr>
                            <th class="py-2 pr-4">#</th>
                            <th class="py-2 pr-4">Round</th>
                            <th class="py-2 pr-4">Dice</th>
                            <th class="py-2 pr-4">Starts about</th>
                            <th class="py-2 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-800">
                        @forelse ($presetResults as $presetResult)
                            @php($expectedRoundNumber = $queueRoundNumber($presetResults->firstItem() + $loop->index))
                            <tr>
                                <td class="py-2 pr-4 tabular-nums text-stone-500">{{ $presetResults->firstItem() + $loop->index }}</td>
                                <td class="py-2 pr-4 tabular-nums">≈ #{{ $expectedRoundNumber }}</td>
                                <td class="py-2 pr-4 font-medium">{{ $diceLabels($presetResult->dice) }}</td>
                                <td class="py-2 pr-4 tabular-nums text-stone-400">{{ $startsAbout($expectedRoundNumber) ?? 'when the game resumes' }}</td>
                                <td class="py-2">
                                    <div class="flex justify-end gap-1">
                                        @foreach ([PresetResultController::MOVE_TOP => 'Top', PresetResultController::MOVE_UP => '↑', PresetResultController::MOVE_DOWN => '↓'] as $direction => $buttonLabel)
                                            <form method="POST" action="{{ route('admin.presets.move', $presetResult) }}">
                                                @csrf
                                                <input type="hidden" name="direction" value="{{ $direction }}">
                                                <button type="submit" title="Move {{ $direction }}" class="cursor-pointer rounded-md border border-stone-700 px-2 py-1 text-xs hover:bg-stone-800">{{ $buttonLabel }}</button>
                                            </form>
                                        @endforeach
                                        <form method="POST" action="{{ route('admin.presets.destroy', $presetResult) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cursor-pointer rounded-md border border-red-800 px-2 py-1 text-xs text-red-300 hover:bg-red-950">Remove</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-stone-500">No presets waiting. Rounds roll the normal way (or by the modes that are on).</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">{{ $presetResults->links() }}</div>
        </x-admin.card>
    </div>

    <x-admin.card title="Set for particular rounds">
        @if ($scheduledPresetResults->isNotEmpty())
            <form method="POST" action="{{ route('admin.presets.clear') }}" onsubmit="return confirm('Remove every preset set for a particular round?')" class="mb-3 flex justify-end">
                @csrf
                @method('DELETE')
                <input type="hidden" name="which" value="{{ PresetResultController::CLEAR_SCHEDULED }}">
                <button type="submit" class="cursor-pointer rounded-md border border-red-800 px-3 py-1.5 text-sm text-red-300 hover:bg-red-950">Remove all</button>
            </form>
        @endif

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Round</th>
                        <th class="py-2 pr-4">Dice</th>
                        <th class="py-2 pr-4">Starts about</th>
                        <th class="py-2 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($scheduledPresetResults as $scheduledPreset)
                        <tr>
                            <td class="py-2 pr-4 font-medium tabular-nums">#{{ $scheduledPreset->round_number }}</td>
                            <td class="py-2 pr-4">{{ $diceLabels($scheduledPreset->dice) }}</td>
                            <td class="py-2 pr-4 tabular-nums text-stone-400">
                                @if ($scheduledPreset->round_number <= $latestRoundNumber)
                                    <span class="text-red-300">Missed: that round number was skipped</span>
                                @else
                                    {{ $startsAbout($scheduledPreset->round_number) ?? 'when the game resumes' }}
                                @endif
                            </td>
                            <td class="py-2 text-right">
                                <form method="POST" action="{{ route('admin.presets.destroy', $scheduledPreset) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="cursor-pointer rounded-md border border-red-800 px-2 py-1 text-xs text-red-300 hover:bg-red-950">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-stone-500">No round has its own preset. Use "Set a particular round" above.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>

    <x-admin.card title="Recently used presets">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Round</th>
                        <th class="py-2 pr-4">Preset dice</th>
                        <th class="py-2 pr-4">Result</th>
                        <th class="py-2">Used at</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($usedPresetResults as $usedPreset)
                        <tr>
                            <td class="py-2 pr-4 tabular-nums">{{ $usedPreset->round_id ? '#'.$usedPreset->round_id : '—' }}</td>
                            <td class="py-2 pr-4">{{ $diceLabels($usedPreset->dice) }}</td>
                            <td class="py-2 pr-4">
                                @if ($usedPreset->round?->dice)
                                    {{ $diceLabels($usedPreset->round->dice) }}
                                    @if ($usedPreset->round->dice->map->value->all() !== $usedPreset->dice->map->value->all())
                                        <span class="text-xs text-stone-500">(changed on Control)</span>
                                    @endif
                                @elseif ($usedPreset->round)
                                    <span class="text-amber-300">Running</span>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="py-2 text-stone-400">{{ $usedPreset->used_at->format('d M, h:i:s A') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-stone-500">No preset has been used yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>
</x-admin.layout>
