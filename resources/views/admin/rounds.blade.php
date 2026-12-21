<x-admin.layout title="Rounds">
    <x-admin.card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Round</th>
                        <th class="py-2 pr-4">Time</th>
                        <th class="py-2 pr-4">Dice</th>
                        <th class="py-2 pr-4 text-right">Player bets</th>
                        <th class="py-2 pr-4 text-right">Paid to players</th>
                        <th class="py-2 pr-4 text-right">Bot bets</th>
                        <th class="py-2 text-right">Paid to bots</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($rounds as $round)
                        <tr>
                            <td class="py-2 pr-4">#{{ $round->id }}</td>
                            <td class="py-2 pr-4 text-stone-400">{{ $round->starts_at->format('d M, h:i A') }}</td>
                            <td class="py-2 pr-4">
                                @if ($round->dice)
                                    {{ $round->dice->map(fn ($face) => $face->label())->implode(' · ') }}
                                    @if ($round->admin_dice)
                                        <span class="ml-1 rounded bg-amber-500/15 px-1.5 py-0.5 text-xs text-amber-300">Set by admin</span>
                                    @elseif ($round->hasResultShapedByModes())
                                        <span class="ml-1 rounded bg-amber-500/15 px-1.5 py-0.5 text-xs text-amber-300">{{ $round->result_modes->map->label()->implode(' → ') }}</span>
                                    @endif
                                @else
                                    <span class="text-amber-300">Running</span>
                                @endif
                            </td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($round->player_stake ?? 0) }} <span class="text-xs text-stone-500">({{ $round->player_bet_count }})</span></td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($round->player_payout ?? 0) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($round->bot_stake ?? 0) }} <span class="text-xs text-stone-500">({{ $round->bot_bet_count }})</span></td>
                            <td class="py-2 text-right tabular-nums">₹{{ number_format($round->bot_payout ?? 0) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-4 text-stone-500">No rounds yet. Open the game or run <code>php artisan game:run</code>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $rounds->links() }}</div>
    </x-admin.card>
</x-admin.layout>
