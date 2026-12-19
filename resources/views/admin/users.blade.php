@use('App\Http\Controllers\Admin\UserController')

@php
    $statusFilters = [null => 'All', UserController::STATUS_ACTIVE => 'Active', UserController::STATUS_BLOCKED => 'Blocked'];
@endphp

<x-admin.layout title="Users">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-admin.stat label="Real players" :value="number_format($playerCount)" />
        <x-admin.stat label="Blocked" :value="number_format($blockedCount)" :href="route('admin.users.index', ['status' => UserController::STATUS_BLOCKED])" />
        <x-admin.stat label="Player balances" :value="'₹'.number_format($playerBalances)" />
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3">
        <nav class="flex gap-2 text-sm">
            @foreach ($statusFilters as $statusValue => $statusLabel)
                <a href="{{ route('admin.users.index', array_filter(['status' => $statusValue ?: null, 'search' => $search ?: null])) }}" @class([
                    'rounded-full border px-3 py-1',
                    'border-amber-500 bg-amber-500/15 text-amber-300' => ($statusValue ?: null) === $status,
                    'border-stone-700 text-stone-400 hover:text-stone-100' => ($statusValue ?: null) !== $status,
                ])>{{ $statusLabel }}</a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <input type="search" name="search" value="{{ $search }}" placeholder="Name, mobile, email, ID or invite code" aria-label="Search players" class="w-72 rounded-md border border-stone-700 bg-stone-950 px-3 py-2 text-sm">
            <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-2 text-sm font-medium text-stone-950 hover:bg-amber-400">Search</button>
            @if ($search !== '')
                <a href="{{ route('admin.users.index', array_filter(['status' => $status])) }}" class="rounded-md border border-stone-700 px-3 py-2 text-sm text-stone-400 hover:text-stone-100">Clear</a>
            @endif
        </form>
    </div>

    <x-admin.card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Player</th>
                        <th class="py-2 pr-4">Mobile</th>
                        <th class="py-2 pr-4 text-right">Balance</th>
                        <th class="py-2 pr-4 text-right">Wagering left</th>
                        <th class="py-2 pr-4 text-right">Bets</th>
                        <th class="py-2 pr-4 text-right">Staked</th>
                        <th class="py-2 pr-4 text-right">Won</th>
                        <th class="py-2 pr-4">Joined</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($players as $player)
                        <tr>
                            <td class="py-2 pr-4">
                                <a href="{{ route('admin.users.show', $player) }}" class="font-medium text-stone-100 hover:text-amber-300">{{ $player->name }}</a>
                                <span class="block text-xs text-stone-500">#{{ $player->id }}@if ($player->is_admin) · <span class="text-amber-400">Admin</span>@endif</span>
                            </td>
                            <td class="py-2 pr-4 tabular-nums">{{ $player->country_code }} {{ $player->mobile }}</td>
                            <td class="py-2 pr-4 text-right font-semibold tabular-nums">₹{{ number_format($player->balance) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums text-stone-400">₹{{ number_format($player->wagering_remaining) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($player->bets_count) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($player->bets_sum_amount ?? 0) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($player->bets_sum_payout ?? 0) }}</td>
                            <td class="py-2 pr-4 text-stone-400">{{ $player->created_at->format('d M Y') }}</td>
                            <td class="py-2 pr-4">
                                @if ($player->is_active)
                                    <span class="rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs text-emerald-300">Active</span>
                                @else
                                    <span class="rounded-full bg-red-500/15 px-2 py-0.5 text-xs text-red-300">Blocked</span>
                                @endif
                            </td>
                            <td class="py-2 text-right">
                                <a href="{{ route('admin.users.show', $player) }}" class="rounded-md border border-stone-700 px-3 py-1 text-xs hover:bg-stone-800">Manage</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-6 text-center text-stone-500">No players found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $players->links() }}</div>
    </x-admin.card>
</x-admin.layout>
