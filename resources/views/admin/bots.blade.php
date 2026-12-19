@php
    $inputClass = 'w-full rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-sm';
    $amountFields = [
        'min_bet_amount' => 'Min bot bet (₹)',
        'max_bet_amount' => 'Max bot bet (₹)',
        'max_bets_per_bot' => 'Bets per bot per round (1–'.config('game.max_bets_per_round').')',
    ];
    $timeSlots = config('game.bots.time_slots');
    $slotRanges = $settings->bots_per_time_slot;
    $totalSymbolWeight = max(1, array_sum($settings->symbol_weights));
@endphp

<x-admin.layout title="Bots">
    <div class="grid gap-6 lg:grid-cols-3">
        <x-admin.card title="Bot behaviour" class="lg:col-span-2">
            <form method="POST" action="{{ route('admin.bots.settings.update') }}" class="flex flex-col gap-6">
                @csrf
                @method('PUT')

                <label class="flex items-center gap-3">
                    <input type="hidden" name="is_enabled" value="0">
                    <input type="checkbox" name="is_enabled" value="1" @checked(old('is_enabled', $settings->is_enabled)) class="size-4 accent-amber-500">
                    <span>Bots place bets automatically</span>
                </label>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-sm font-medium">Bots betting in each time slot</legend>
                    <table class="w-full text-left text-sm">
                        <thead class="text-xs uppercase text-stone-400">
                            <tr>
                                <th class="py-1 pr-4 font-normal">Betting time</th>
                                <th class="py-1 pr-4 font-normal">Min bots</th>
                                <th class="py-1 font-normal">Max bots</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($timeSlots as $index => $slot)
                                <tr>
                                    <td class="py-1 pr-4 tabular-nums text-stone-300">{{ $slot['from'] }}–{{ $slot['to'] }} sec</td>
                                    @foreach (['min', 'max'] as $bound)
                                        <td @class(['py-1', 'pr-4' => $bound === 'min'])>
                                            <input type="number" name="bots_per_time_slot[{{ $index }}][{{ $bound }}]" value="{{ old("bots_per_time_slot.{$index}.{$bound}", $slotRanges[$index][$bound] ?? 0) }}" min="0" required aria-label="{{ ucfirst($bound) }} bots for {{ $slot['from'] }}–{{ $slot['to'] }} sec" class="{{ $inputClass }}">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-t border-stone-800 text-stone-400">
                            <tr>
                                <td class="pt-2 pr-4">Per round</td>
                                <td class="pt-2 pr-4 tabular-nums">{{ array_sum(array_column($slotRanges, 'min')) }}</td>
                                <td class="pt-2 tabular-nums">{{ array_sum(array_column($slotRanges, 'max')) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                    <p class="text-xs text-stone-500">
                        Times are for the 60s timer (betting closes at 55s). With a shorter timer every slot shrinks to fit, e.g. on 30s
                        the first slot is the first ~4.5 seconds. If the slots ask for more bots than the {{ $activeBotCount }} active ones,
                        every slot is scaled down evenly.
                    </p>
                </fieldset>

                <div class="grid gap-4 sm:grid-cols-3">
                    @foreach ($amountFields as $field => $label)
                        <label class="flex flex-col gap-1 text-sm">
                            <span class="text-stone-400">{{ $label }}</span>
                            <input type="number" name="{{ $field }}" value="{{ old($field, $settings->$field) }}" min="0" required class="{{ $inputClass }}">
                        </label>
                    @endforeach
                </div>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-2 text-sm font-medium">Which symbols bots bet on</legend>
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        @foreach (\App\Enums\Symbol::cases() as $symbol)
                            <label class="flex flex-col gap-1 text-sm">
                                <span class="flex justify-between text-stone-400">
                                    {{ $symbol->label() }}
                                    <span class="tabular-nums text-stone-500">{{ round($settings->symbolWeight($symbol) / $totalSymbolWeight * 100) }}%</span>
                                </span>
                                <input type="number" name="symbol_weights[{{ $symbol->value }}]" value="{{ old("symbol_weights.{$symbol->value}", $settings->symbolWeight($symbol)) }}" min="0" max="100" required class="{{ $inputClass }}">
                            </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-stone-500">
                        Weight 0–100. A symbol with double the weight gets about double the bot bets; 0 means bots never bet on it.
                        The % shows each symbol's share with the saved weights.
                    </p>
                </fieldset>

                <p class="text-xs text-stone-500">Bot bet amounts are random in your range. Changes apply from the next round.</p>

                <div>
                    <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Save settings</button>
                </div>
            </form>
        </x-admin.card>

        <div class="flex flex-col gap-6">
            <x-admin.card title="Add money to all bots">
                <div class="flex flex-col gap-3 text-sm">
                    <p class="text-stone-400">The amount is added to every one of the {{ $botCount }} bots at once (demo coins).</p>

                    @if ($botsBelowLowestBetCount > 0)
                        <p class="rounded-md border border-amber-800 bg-amber-950/40 px-3 py-2 text-amber-200">
                            {{ $botsBelowLowestBetCount }} of {{ $botCount }} bots have less than ₹{{ number_format($lowestBotBet) }}, the smallest bot bet, so they can't bet.
                        </p>
                    @endif

                    <div class="grid grid-cols-3 gap-2">
                        @foreach ($quickCreditAmounts as $quickCreditAmount)
                            <form method="POST" action="{{ route('admin.bots.credit-all') }}">
                                @csrf
                                <input type="hidden" name="amount" value="{{ $quickCreditAmount }}">
                                <button type="submit" class="w-full cursor-pointer rounded-md border border-amber-700 px-2 py-2 font-medium text-amber-300 hover:bg-amber-950">+₹{{ number_format($quickCreditAmount) }}</button>
                            </form>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('admin.bots.credit-all') }}" class="flex flex-col gap-2">
                        @csrf
                        <label for="credit_all_amount" class="text-stone-400">Or enter an amount for each bot (₹)</label>
                        <div class="flex gap-2">
                            <input id="credit_all_amount" type="number" name="amount" min="1" max="{{ $maxCredit }}" step="1" placeholder="e.g. 2500" required class="{{ $inputClass }}">
                            <button type="submit" class="shrink-0 cursor-pointer rounded-md bg-amber-500 px-4 py-2 font-medium text-stone-950 hover:bg-amber-400">Add to all</button>
                        </div>
                        @error('amount')
                            <p class="text-red-400">{{ $message }}</p>
                        @enderror
                    </form>
                </div>
            </x-admin.card>

            <x-admin.card title="All bots">
                <div class="flex flex-col gap-3">
                    <div class="flex gap-2">
                        <form method="POST" action="{{ route('admin.bots.toggle-all') }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="is_active" value="1">
                            <button type="submit" class="w-full cursor-pointer rounded-md border border-emerald-700 px-3 py-2 text-sm text-emerald-300 hover:bg-emerald-950">Activate all</button>
                        </form>
                        <form method="POST" action="{{ route('admin.bots.toggle-all') }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="is_active" value="0">
                            <button type="submit" class="w-full cursor-pointer rounded-md border border-red-800 px-3 py-2 text-sm text-red-300 hover:bg-red-950">Deactivate all</button>
                        </form>
                    </div>

                </div>
            </x-admin.card>

            <x-admin.card title="Create bots">
                <form method="POST" action="{{ route('admin.bots.store') }}" class="flex flex-col gap-3 text-sm">
                    @csrf
                    <label class="flex flex-col gap-1">
                        <span class="text-stone-400">How many</span>
                        <input type="number" name="count" min="1" max="100" value="10" required class="{{ $inputClass }}">
                    </label>
                    <label class="flex flex-col gap-1">
                        <span class="text-stone-400">Starting balance (₹)</span>
                        <input type="number" name="starting_balance" min="0" value="{{ config('game.bots.starting_balance') }}" required class="{{ $inputClass }}">
                    </label>
                    <button type="submit" class="cursor-pointer rounded-md bg-stone-700 px-3 py-2 hover:bg-stone-600">Create</button>
                </form>
            </x-admin.card>
        </div>
    </div>

    <x-admin.card title="Bot players">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Bot</th>
                        <th class="py-2 pr-4 text-right">Balance</th>
                        <th class="py-2 pr-4 text-right">Bets</th>
                        <th class="py-2 pr-4 text-right">Staked</th>
                        <th class="py-2 pr-4 text-right">Won</th>
                        <th class="py-2 pr-4">Add coins</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @foreach ($bots as $bot)
                        <tr>
                            <td class="py-2 pr-4">
                                <form method="POST" action="{{ route('admin.bots.rename', $bot) }}" class="flex items-center gap-1">
                                    @csrf
                                    @method('PATCH')
                                    <input type="text" name="name" value="{{ $bot->name }}" maxlength="50" required aria-label="Name of bot #{{ $bot->id }}" class="w-40 rounded-md border border-stone-700 bg-stone-950 px-2 py-1 text-sm">
                                    <button type="submit" class="cursor-pointer rounded-md bg-stone-700 px-2 py-1 hover:bg-stone-600">Save</button>
                                    <span class="text-xs text-stone-500">#{{ $bot->id }}</span>
                                </form>
                            </td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($bot->balance) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($bot->bets_count) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($bot->bets_sum_amount ?? 0) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($bot->bets_sum_payout ?? 0) }}</td>
                            <td class="py-2 pr-4">
                                <form method="POST" action="{{ route('admin.bots.credit', $bot) }}" class="flex gap-1">
                                    @csrf
                                    <input type="number" name="amount" min="1" placeholder="₹" required class="w-24 rounded-md border border-stone-700 bg-stone-950 px-2 py-1 text-sm">
                                    <button type="submit" class="cursor-pointer rounded-md bg-stone-700 px-2 py-1 hover:bg-stone-600">Add</button>
                                </form>
                            </td>
                            <td class="py-2">
                                <form method="POST" action="{{ route('admin.bots.toggle', $bot) }}">
                                    @csrf
                                    <button type="submit" @class([
                                        'cursor-pointer rounded-full px-3 py-1 text-xs font-medium',
                                        'bg-emerald-500/15 text-emerald-300 hover:bg-emerald-500/25' => $bot->is_active,
                                        'bg-stone-700/50 text-stone-400 hover:bg-stone-700' => ! $bot->is_active,
                                    ])>{{ $bot->is_active ? 'Active' : 'Off' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $bots->links() }}</div>
    </x-admin.card>
</x-admin.layout>
