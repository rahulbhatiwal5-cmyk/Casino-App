<x-admin.layout title="Player Reports">
    <nav class="flex gap-2 text-sm">
        @foreach ($statuses as $statusOption)
            <a href="{{ route('admin.reports.index', ['status' => $statusOption->value]) }}" @class([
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
                        <th class="py-2 pr-4">Problem</th>
                        <th class="py-2 pr-4">Sent</th>
                        <th class="py-2">{{ $status->value === 'open' ? 'Action' : 'Resolved' }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($problemReports as $problemReport)
                        <tr class="align-top">
                            <td class="py-3 pr-4">
                                {{ $problemReport->user->name }}
                                <span class="block text-xs text-stone-500">{{ $problemReport->user->country_code }} {{ $problemReport->user->mobile }}</span>
                            </td>
                            <td class="max-w-md py-3 pr-4">
                                <span class="rounded bg-stone-800 px-1.5 py-0.5 text-xs text-amber-300">{{ $problemReport->category->label() }}</span>
                                <p class="mt-1 whitespace-pre-line text-stone-300">{{ $problemReport->message }}</p>
                            </td>
                            <td class="py-3 pr-4 whitespace-nowrap text-stone-400">{{ $problemReport->created_at->format('d M, h:i A') }}</td>
                            <td class="py-3">
                                @if ($problemReport->isOpen())
                                    <form method="POST" action="{{ route('admin.reports.resolve', $problemReport) }}" class="flex flex-wrap gap-2">
                                        @csrf
                                        <input type="text" name="admin_reply" maxlength="500" placeholder="Reply to the player (optional)" class="w-56 rounded-md border border-stone-700 bg-stone-950 px-2 py-1.5 text-sm">
                                        <button type="submit" class="cursor-pointer rounded-md bg-emerald-600 px-3 py-1.5 font-medium text-white hover:bg-emerald-500">Mark resolved</button>
                                    </form>
                                @else
                                    <span class="text-stone-400">
                                        {{ $problemReport->resolver?->name ?? '—' }} · {{ $problemReport->resolved_at?->format('d M, h:i A') }}
                                        @if ($problemReport->admin_reply)
                                            <span class="block text-xs">{{ $problemReport->admin_reply }}</span>
                                        @endif
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-4 text-stone-500">No {{ $status->value }} reports.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $problemReports->links() }}</div>
    </x-admin.card>
</x-admin.layout>
