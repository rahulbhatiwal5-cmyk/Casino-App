@php
    $secondsUntil = fn ($moment): int => max(0, (int) ceil(now()->diffInSeconds($moment)));
    $playerTotal = array_sum(array_column($symbolTotals, 'playerAmount'));
    $botTotal = array_sum(array_column($symbolTotals, 'botAmount'));
@endphp

<div class="flex flex-col gap-6" data-live-round="{{ $round->id }}">
    <x-admin.card>
        <div class="flex flex-wrap items-baseline justify-between gap-2">
            <h2 class="text-base font-semibold text-stone-100">Round #{{ $round->id }}</h2>
            <p class="text-sm tabular-nums">
                @if ($round->isAcceptingBets())
                    <span class="text-emerald-300">Betting open</span> · closes in {{ $secondsUntil($round->betting_closes_at) }}s
                @elseif ($round->canHaveResultSet())
                    <span class="text-amber-300">Bets closed</span> · dice roll in {{ $secondsUntil($round->rolls_at) }}s
                @else
                    <span class="text-stone-400">Dice rolled:</span> {{ $round->dice?->map->label()->implode(' · ') }}
                @endif
            </p>
        </div>

        @if ($round->admin_dice)
            <p class="mt-3 rounded-md border border-amber-800 bg-amber-950/40 px-3 py-2 text-sm text-amber-200">
                Result set by {{ $round->adminDiceSetter?->name ?? 'an admin' }}: {{ $round->admin_dice->map->label()->implode(' · ') }}
                @if ($round->presetResult)
                    <span class="text-amber-300/70">(from the preset queue)</span>
                @endif
            </p>
        @elseif ($round->hasResultShapedByModes())
            <p class="mt-3 rounded-md border border-amber-800 bg-amber-950/40 px-3 py-2 text-sm text-amber-200">
                Result picked by {{ $round->result_modes->map->label()->implode(' → ') }}: {{ $round->dice->map->label()->implode(' · ') }}
            </p>
        @elseif ($activeModes->isNotEmpty() && ! $round->isSettled())
            <p class="mt-3 rounded-md border border-amber-800 bg-amber-950/40 px-3 py-2 text-sm text-amber-200">
                Modes on: {{ $activeModes->map(fn ($gameMode) => $gameMode->mode->label())->implode(' → ') }}.
            </p>
        @endif

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Symbol</th>
                        <th class="py-2 pr-4 text-right">Real players</th>
                        <th class="py-2 pr-4 text-right">Real bets</th>
                        <th class="py-2 text-right">Bot bets</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @foreach ($symbolTotals as $total)
                        <tr @class(['text-stone-500' => $total['players'] === 0])>
                            <td class="py-2 pr-4">{{ $total['symbol']->label() }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ $total['players'] }}</td>
                            <td @class(['py-2 pr-4 text-right tabular-nums', 'font-medium text-stone-50' => $total['playerAmount'] > 0])>₹{{ number_format($total['playerAmount']) }}</td>
                            <td class="py-2 text-right tabular-nums text-stone-400">₹{{ number_format($total['botAmount']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-stone-700 text-stone-300">
                    <tr>
                        <td class="py-2 pr-4">Total</td>
                        <td class="py-2 pr-4 text-right tabular-nums">{{ $playerBets->unique('user_id')->count() }}</td>
                        <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($playerTotal) }}</td>
                        <td class="py-2 text-right tabular-nums text-stone-400">₹{{ number_format($botTotal) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-admin.card>

    <x-admin.card title="Real players' bets this round">
        @if ($playerBets->isEmpty())
            <p class="text-sm text-stone-500">No real player has bet this round yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs uppercase text-stone-400">
                        <tr>
                            <th class="py-2 pr-4">Player</th>
                            <th class="py-2 pr-4">Symbol</th>
                            <th class="py-2 pr-4 text-right">Amount</th>
                            <th class="py-2 text-right">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-800">
                        @foreach ($playerBets as $bet)
                            <tr>
                                <td class="py-2 pr-4">{{ $bet->user->name }} <span class="text-xs text-stone-500">#{{ $bet->user_id }}</span></td>
                                <td class="py-2 pr-4">{{ $bet->symbol->label() }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($bet->amount) }}</td>
                                <td class="py-2 text-right tabular-nums text-stone-400">{{ $bet->created_at->format('h:i:s A') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-admin.card>
</div>
