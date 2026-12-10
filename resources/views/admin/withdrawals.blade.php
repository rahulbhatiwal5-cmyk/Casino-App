@use('App\Enums\WithdrawalMethod')

<x-admin.layout title="Withdrawal Requests">
    <p class="rounded-lg border border-amber-700/60 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">
        Demo only: approving a withdrawal sends no real money. The coins were taken from the player's balance when they asked; rejecting gives them back.
    </p>

    <nav class="flex gap-2 text-sm">
        @foreach ($statuses as $statusOption)
            <a href="{{ route('admin.withdrawals.index', ['status' => $statusOption->value]) }}" @class([
                'rounded-full border px-3 py-1',
                'border-amber-500 bg-amber-500/15 text-amber-300' => $statusOption === $status,
                'border-stone-700 text-stone-400 hover:text-stone-100' => $statusOption !== $status,
            ])>{{ ucfirst($statusOption->value) }}</a>
        @endforeach
    </nav>

    <x-admin.card>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Player</th>
                        <th class="py-2 pr-4 text-right">Amount</th>
                        <th class="py-2 pr-4 text-right">Tax</th>
                        <th class="py-2 pr-4 text-right">Pay out</th>
                        <th class="py-2 pr-4">Send to (demo)</th>
                        <th class="py-2 pr-4">Asked</th>
                        <th class="py-2">{{ $status->value === 'pending' ? 'Action' : 'Reviewed' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($withdrawalRequests as $withdrawalRequest)
                        <tr class="align-top">
                            <td class="py-3 pr-4">
                                {{ $withdrawalRequest->user->name }}
                                <span class="block text-xs text-stone-500">{{ $withdrawalRequest->user->country_code }} {{ $withdrawalRequest->user->mobile }}</span>
                            </td>
                            <td class="py-3 pr-4 text-right font-semibold tabular-nums">₹{{ number_format($withdrawalRequest->amount) }}</td>
                            <td class="py-3 pr-4 text-right tabular-nums text-red-300">₹{{ number_format($withdrawalRequest->tax_amount) }}</td>
                            <td class="py-3 pr-4 text-right font-semibold tabular-nums text-emerald-300">₹{{ number_format($withdrawalRequest->payout_amount) }}</td>
                            <td class="py-3 pr-4">
                                <span class="text-xs uppercase text-stone-400">{{ $withdrawalRequest->method->label() }}</span>
                                @if ($withdrawalRequest->method === WithdrawalMethod::Bank)
                                    <span class="block">{{ $withdrawalRequest->bank_account_name }}</span>
                                    <span class="block font-mono">{{ $withdrawalRequest->bank_account_number }}</span>
                                    <span class="block font-mono text-stone-400">IFSC {{ $withdrawalRequest->bank_ifsc }}</span>
                                @else
                                    <span class="block font-mono">{{ $withdrawalRequest->upi_id }}</span>
                                    @if ($withdrawalRequest->upiQrUrl())
                                        <a href="{{ $withdrawalRequest->upiQrUrl() }}" target="_blank" rel="noopener" class="mt-1 inline-block">
                                            <img src="{{ $withdrawalRequest->upiQrUrl() }}" alt="Player's QR (demo copy)" class="h-14 w-14 rounded bg-white object-cover">
                                        </a>
                                    @endif
                                @endif
                            </td>
                            <td class="py-3 pr-4 text-stone-400">{{ $withdrawalRequest->created_at->format('d M, h:i A') }}</td>
                            <td class="py-3">
                                @if ($withdrawalRequest->isPending())
                                    <div class="flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('admin.withdrawals.approve', $withdrawalRequest) }}">
                                            @csrf
                                            <button type="submit" class="cursor-pointer rounded-md bg-emerald-600 px-3 py-1.5 font-medium text-white hover:bg-emerald-500">Approve (demo)</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.withdrawals.reject', $withdrawalRequest) }}" class="flex gap-2">
                                            @csrf
                                            <input type="text" name="admin_note" maxlength="255" placeholder="Reason (optional)" class="w-40 rounded-md border border-stone-700 bg-stone-950 px-2 py-1.5 text-sm">
                                            <button type="submit" class="cursor-pointer rounded-md bg-red-700 px-3 py-1.5 font-medium text-white hover:bg-red-600">Reject &amp; refund</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-stone-400">
                                        {{ $withdrawalRequest->reviewer?->name ?? '—' }} · {{ $withdrawalRequest->reviewed_at?->format('d M, h:i A') }}
                                        @if ($withdrawalRequest->admin_note)
                                            <span class="block text-xs">{{ $withdrawalRequest->admin_note }}</span>
                                        @endif
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-4 text-stone-500">No {{ $status->value }} withdrawals.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $withdrawalRequests->links() }}</div>
    </x-admin.card>
</x-admin.layout>
