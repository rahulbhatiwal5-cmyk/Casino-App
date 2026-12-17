<x-admin.layout title="Visit reports">
    <x-admin.card>
        <form method="GET" action="{{ route('admin.visits.index') }}" class="flex flex-wrap items-end gap-3 text-sm">
            <label class="flex flex-col gap-1">
                <span class="text-xs uppercase tracking-wide text-stone-400">Page</span>
                <select name="page_name" class="rounded-md border border-stone-700 bg-stone-950 px-3 py-1.5 text-stone-100">
                    <option value="">All pages</option>
                    @foreach ($pages as $page => $label)
                        <option value="{{ $page }}" @selected($selectedPage === $page)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="cursor-pointer rounded-md bg-amber-500 px-4 py-1.5 font-semibold text-stone-950 hover:bg-amber-400">Show</button>
            @if ($selectedPage)
                <a href="{{ route('admin.visits.index') }}" class="py-1.5 text-stone-400 hover:text-stone-100">Clear</a>
            @endif
            <p class="ml-auto text-xs text-stone-500">
                Last 24 hours: {{ $since->format('d M, h:i A') }} – now. Admins and bots are not counted; JSON polls are not page visits.
                Visits are kept for {{ \App\Models\PageVisit::KEEP_DAYS }} days.
            </p>
        </form>
    </x-admin.card>

    <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
        <x-admin.stat label="Visits" :value="number_format($totals['visits'])" />
        <x-admin.stat label="Unique visitors" :value="number_format($totals['visitors'])" />
        <x-admin.stat label="Logged-in players" :value="number_format($totals['players'])" />
        <x-admin.stat label="Guests" :value="number_format($totals['guests'])" />
    </div>

    <x-admin.card title="By page">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Page</th>
                        <th class="py-2 pr-4 text-right">Visits</th>
                        <th class="py-2 pr-4 text-right">Unique visitors</th>
                        <th class="py-2 pr-4 text-right">Logged-in</th>
                        <th class="py-2 pr-4 text-right">Guests</th>
                        <th class="py-2 text-right">Last visit</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($pageRows as $row)
                        <tr @class(['bg-amber-500/5' => $selectedPage === $row['page']])>
                            <td class="py-2 pr-4"><a href="{{ route('admin.visits.index', ['page_name' => $row['page']]) }}" class="text-amber-300 hover:underline">{{ $row['label'] }}</a></td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($row['visits']) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($row['visitors']) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($row['players']) }}</td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($row['guests']) }}</td>
                            <td class="py-2 text-right text-stone-400">{{ $row['last_visited_at']->format('d M, h:i A') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-4 text-stone-500">No visits in the last 24 hours.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-admin.card>

    @php($busiestHour = max(1, ...array_column($hourRows, 'visits')))
    <x-admin.card :title="'By hour'.($selectedPage ? ' · '.$pages[$selectedPage] : '')">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Hour</th>
                        <th class="w-1/2 py-2 pr-4"><span class="sr-only">Visits bar</span></th>
                        <th class="py-2 pr-4 text-right">Visits</th>
                        <th class="py-2 text-right">Unique visitors</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @foreach ($hourRows as $row)
                        <tr>
                            <td class="whitespace-nowrap py-1.5 pr-4 text-stone-400">{{ $row['hour']->format('d M, h A') }} – {{ $row['hour']->addHour()->format('h A') }}</td>
                            <td class="py-1.5 pr-4">
                                <div class="h-2 rounded-full bg-amber-500/80" style="width: {{ round($row['visits'] / $busiestHour * 100, 1) }}%"></div>
                            </td>
                            <td class="py-1.5 pr-4 text-right tabular-nums">{{ number_format($row['visits']) }}</td>
                            <td class="py-1.5 text-right tabular-nums">{{ number_format($row['visitors']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-admin.card>

    <x-admin.card :title="'Every visit'.($selectedPage ? ' · '.$pages[$selectedPage] : '')">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="text-xs uppercase text-stone-400">
                    <tr>
                        <th class="py-2 pr-4">Time</th>
                        <th class="py-2 pr-4">Page</th>
                        <th class="py-2">Visitor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-800">
                    @forelse ($visits as $visit)
                        <tr>
                            <td class="whitespace-nowrap py-2 pr-4 text-stone-400">{{ $visit->visited_at->format('d M, h:i:s A') }}</td>
                            <td class="py-2 pr-4">{{ $visit->label() }}</td>
                            <td class="py-2">
                                @if ($visit->isGuest())
                                    <span class="text-stone-400">Guest</span>
                                    <span class="ml-1 font-mono text-xs text-stone-500" title="Same code = same browser">#{{ substr($visit->visitor_key, 6, 6) }}</span>
                                @elseif ($visit->user)
                                    {{ $visit->user->name }} <span class="text-xs text-stone-500">{{ $visit->user->country_code }} {{ $visit->user->mobile }}</span>
                                @else
                                    <span class="text-stone-500">Deleted player</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-stone-500">No visits in the last 24 hours.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $visits->links() }}</div>
    </x-admin.card>
</x-admin.layout>
