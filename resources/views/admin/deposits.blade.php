<x-admin.layout title="Add Money Requests">
    <nav class="flex gap-2 text-sm">
        @foreach ($statuses as $statusOption)
            <a href="{{ route('admin.deposits.index', ['status' => $statusOption->value]) }}" @class([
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
                        <th class="py-2 pr-4">UTR</th>
                        <th class="py-2 pr-4">Sent</th>
                        <th class="py-2">{{ $status->value === 'pending' ? 'Action' : 'Reviewed' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($depositRequests as $depositRequest)
                        <tr class="align-top">
                            <td class="py-3 pr-4">
                                {{ $depositRequest->user->name }}
                                <span class="block text-xs text-stone-500">{{ $depositRequest->user->country_code }} {{ $depositRequest->user->mobile }}</span>
                            </td>
                            <td class="py-3 pr-4 text-right font-semibold tabular-nums">
                                ₹{{ number_format($depositRequest->amount) }}
                                @if ($depositRequest->bonus_amount > 0)
                                    <span class="block text-xs font-normal text-emerald-400">+₹{{ number_format($depositRequest->bonus_amount) }} bonus · {{ $depositRequest->coupon_code }}</span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 font-mono">{{ $depositRequest->utr }}</td>
                            <td class="py-3 pr-4 text-stone-400">{{ $depositRequest->created_at->format('d M, h:i A') }}</td>
                            <td class="py-3">
                                @if ($depositRequest->isPending())
                                    <div class="flex flex-wrap gap-2">
                                        <form method="POST" action="{{ route('admin.deposits.approve', $depositRequest) }}">
                                            @csrf
                                            <button type="submit" class="cursor-pointer rounded-md bg-emerald-600 px-3 py-1.5 font-medium text-white hover:bg-emerald-500">Approve</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.deposits.reject', $depositRequest) }}" class="flex gap-2">
                                            @csrf
                                            <input type="text" name="admin_note" maxlength="255" placeholder="Reason (optional)" class="w-40 rounded-md border border-stone-700 bg-stone-950 px-2 py-1.5 text-sm">
                                            <button type="submit" class="cursor-pointer rounded-md bg-red-700 px-3 py-1.5 font-medium text-white hover:bg-red-600">Reject</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-stone-400">
                                        {{ $depositRequest->reviewer?->name ?? '—' }} · {{ $depositRequest->reviewed_at?->format('d M, h:i A') }}
                                        @if ($depositRequest->admin_note)
                                            <span class="block text-xs">{{ $depositRequest->admin_note }}</span>
                                        @endif
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-4 text-stone-500">No {{ $status->value }} requests.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $depositRequests->links() }}</div>
    </x-admin.card>
</x-admin.layout>
