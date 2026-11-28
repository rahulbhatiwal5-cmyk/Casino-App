@props(['label', 'value', 'href' => null])

<div class="rounded-xl border border-stone-800 bg-stone-900 p-4">
    <p class="text-xs uppercase tracking-wide text-stone-400">{{ $label }}</p>
    <p class="mt-1 text-2xl font-semibold tabular-nums text-stone-50">
        @if ($href)
            <a href="{{ $href }}" class="hover:text-amber-300">{{ $value }}</a>
        @else
            {{ $value }}
        @endif
    </p>
</div>
