@props(['bets'])

<style>
    .bets-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 8px; }
    .bets-list li { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 12px; background: rgba(0, 0, 0, .3); border: 1px solid rgba(245, 200, 66, .18); font-size: 13.5px; color: var(--text-soft); }
    .bets-list .symbol { font-weight: 800; color: var(--cream); }
    .bets-list .meta { display: block; margin-top: 2px; font-size: 11.5px; opacity: .8; }
    .bets-list .result { flex: none; text-align: right; font-weight: 800; white-space: nowrap; }
    .bets-list .result .meta { font-weight: 600; }
    .bets-list .won { color: #7dff8a; }
    .bets-list .lost { color: #ff8a8a; }
    .bets-list .pending { color: #ffd36b; }
</style>

<ul class="bets-list">
    @foreach ($bets as $bet)
        <li>
            <span>
                <span class="symbol">{{ $bet->symbol->label() }}</span> · ₹{{ number_format($bet->amount) }}
                <span class="meta">
                    Round #{{ $bet->round_id }} · {{ $bet->created_at->format('d M, h:i A') }}
                    @if ($bet->round->hasResultShown())
                        <br>Dice: {{ $bet->round->dice->map->label()->join(' · ') }}
                    @endif
                </span>
            </span>

            @if (! $bet->round->hasResultShown())
                <span class="result pending">Pending</span>
            @elseif ($bet->payout > 0)
                <span class="result won">+₹{{ number_format($bet->payout) }}<span class="meta">Won · {{ $bet->matches }}x match</span></span>
            @else
                <span class="result lost">−₹{{ number_format($bet->amount) }}<span class="meta">Lost</span></span>
            @endif
        </li>
    @endforeach
</ul>
