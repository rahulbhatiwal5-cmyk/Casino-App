<x-admin.layout title="Dashboard">
    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <x-admin.stat label="Pending add money" :value="$pendingDeposits" :href="route('admin.deposits.index')" />
        <x-admin.stat label="Pending withdrawals" :value="$pendingWithdrawals" :href="route('admin.withdrawals.index')" />
        <x-admin.stat label="Open reports" :value="$openReports" :href="route('admin.reports.index')" />
        <x-admin.stat label="Online players (logged in)" :value="number_format($onlinePlayers)" />
        <x-admin.stat label="Online guests" :value="number_format($onlineGuests)" />
        <x-admin.stat label="Real players" :value="number_format($playerCount)" :href="route('admin.users.index')" />
        <x-admin.stat label="Active bots" :value="$activeBotCount.' / '.$botCount" :href="route('admin.bots.index')" />
        <x-admin.stat label="Player balances" :value="'₹'.number_format($playerBalances)" />
        <x-admin.stat label="Player bets today" :value="'₹'.number_format($playerStakeToday)" />
        <x-admin.stat label="Paid to players today" :value="'₹'.number_format($playerPayoutToday)" />
        <x-admin.stat label="House result today" :value="'₹'.number_format($playerStakeToday - $playerPayoutToday)" />
        <x-admin.stat label="Bot balances" :value="'₹'.number_format($botBalances)" />
    </div>

    <p class="-mt-2 text-xs text-stone-500">Online = game page khula hai (pichhle ~{{ \App\Game\OnlinePresence::WINDOW_SECONDS }} sec me). Bots aur admins count nahi hote.</p>

    <x-admin.card title="Newest players">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Name</th>
                        <th class="py-2 pr-4">Mobile</th>
                        <th class="py-2 pr-4">Email</th>
                        <th class="py-2 pr-4 text-right">Balance</th>
                        <th class="py-2 text-right">Pending requests</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($latestPlayers as $player)
                        <tr>
                            <td class="py-2 pr-4"><a href="{{ route('admin.users.show', $player) }}" class="hover:text-amber-300">{{ $player->name }}</a> @if ($player->is_admin)<span class="ml-1 rounded bg-amber-500/20 px-1.5 text-xs text-amber-300">admin</span>@endif</td>
                            <td class="py-2 pr-4">{{ $player->country_code }} {{ $player->mobile }}</td>
                            <td class="py-2 pr-4">{{ $player->email ?? '—' }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">₹{{ number_format($player->balance) }}</td>
                            <td class="py-2 text-right tabular-nums">{{ $player->pending_deposits_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-stone-500">No players yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>
</x-admin.layout>
