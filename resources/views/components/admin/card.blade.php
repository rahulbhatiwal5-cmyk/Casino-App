@props(['title' => null])

<section {{ $attributes->merge(['class' => 'rounded-xl border border-stone-800 bg-stone-900 p-5']) }}>
    @if ($title)
        <h2 class="mb-4 text-base font-semibold text-stone-100">{{ $title }}</h2>
    @endif

    {{ $slot }}
</section>
