<x-auth.layout title="My Bets" heading="My Bets" subtitle="Every bet you placed, newest first." :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .bets-empty { padding: 14px; border-radius: 12px; background: rgba(0, 0, 0, .3); text-align: center; font-size: 13.5px; color: var(--text-soft); }
            .bets-empty a, .bets-pager a { color: var(--gold-2); }
            .bets-pager { display: flex; justify-content: space-between; margin-top: 12px; font-size: 13px; }
        </style>
    </x-slot:styles>

    @if ($bets->isEmpty())
        <p class="bets-empty">No bets yet. <a href="{{ route('jhindi-mindi') }}">Play a round</a> to see your bets here.</p>
    @else
        <x-bet-list :bets="$bets" />

        <div class="bets-pager">
            @if ($bets->previousPageUrl())
                <a href="{{ $bets->previousPageUrl() }}">&larr; Newer</a>
            @else
                <span></span>
            @endif
            @if ($bets->nextPageUrl())
                <a href="{{ $bets->nextPageUrl() }}">Older &rarr;</a>
            @endif
        </div>
    @endif
</x-auth.layout>
