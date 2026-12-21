@php
    $requestStatusLabels = ['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'];

    /*
     * Group this page of wallet history under "Today", "Yesterday" or the date.
     */
    $transactionsByDay = $selectedHistory === 'all'
        ? $historyItems->getCollection()->groupBy(fn ($transaction): string => match (true) {
            $transaction->created_at->isToday() => 'Today',
            $transaction->created_at->isYesterday() => 'Yesterday',
            default => $transaction->created_at->format('d M Y'),
        })
        : collect();

    $emptyMessages = [
        'all' => 'No transactions yet. Add money to get started.',
        'deposits' => 'No add money requests yet.',
        'withdrawals' => 'No withdrawals yet.',
        'bets' => 'No bets yet. Play a round to see your bets here.',
    ];

    $itemNouns = ['all' => 'transaction', 'deposits' => 'request', 'withdrawals' => 'request', 'bets' => 'bet'];
@endphp

<x-auth.layout title="Wallet" heading="Wallet" subtitle="Your money and every transaction" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .wallet-banner { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; border: 1px dashed #ffb347; background: rgba(0, 0, 0, .4); color: #ffd9a0; font-size: 12.5px; text-align: center; line-height: 1.4; }
            .wallet-banner b { color: #ffe14d; }
            .wallet-status { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; background: rgba(40, 120, 50, .35); border: 1px solid #7dff8a; color: #d7ffd9; font-size: 14px; text-align: center; }

            /* Balance card */
            .balance-hero { position: relative; overflow: hidden; padding: 18px 16px 16px; border-radius: 20px; border: 1.5px solid rgba(255, 225, 120, .8); background: radial-gradient(ellipse 90% 70% at 100% 0%, rgba(255, 214, 92, .28), transparent 60%), radial-gradient(ellipse 70% 80% at 0% 100%, rgba(255, 90, 60, .22), transparent 65%), linear-gradient(160deg, #2a0405 0%, #4b0a0c 55%, #1c0203 100%); box-shadow: 0 10px 26px rgba(0, 0, 0, .45), inset 0 0 0 1px rgba(0, 0, 0, .5), inset 0 1px 0 rgba(255, 240, 180, .25); }
            .balance-hero::after { content: ""; position: absolute; top: -40%; left: -60%; width: 40%; height: 180%; background: linear-gradient(90deg, transparent, rgba(255, 240, 190, .14), transparent); transform: rotate(18deg); animation: balance-shine 5s ease-in-out infinite; pointer-events: none; }
            .balance-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
            .balance-label { font-size: 13px; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--cream); opacity: .9; }
            .balance-chip { flex-shrink: 0; padding: 3px 10px; border-radius: 999px; border: 1px solid rgba(255, 211, 107, .55); background: rgba(0, 0, 0, .35); font-size: 11px; font-weight: 600; color: #ffd36b; }
            .balance-amount { display: flex; align-items: baseline; gap: 4px; margin: 6px 0 2px; font-family: 'Lilita One', 'Poppins', sans-serif; font-size: clamp(38px, 12vw, 48px); line-height: 1.05; font-variant-numeric: tabular-nums; background: linear-gradient(180deg, #fff6c2 10%, #f8c740 55%, #c4810f 95%); -webkit-background-clip: text; background-clip: text; color: transparent; filter: drop-shadow(0 2px 0 rgba(60, 20, 0, .8)); }
            .balance-amount small { font-size: .6em; }
            .balance-owner { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 13px; color: var(--text-soft); opacity: .85; }
            .balance-actions { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 16px; }
            .wallet-action { display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 48px; padding: 0 10px; border-radius: 14px; font-size: 15px; font-weight: 800; text-decoration: none; transition: transform .12s, filter .12s; }
            .wallet-action svg { flex-shrink: 0; width: 22px; height: 22px; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
            .wallet-action:hover { transform: translateY(-1px); filter: brightness(1.06); }
            .wallet-action:active { transform: translateY(1px); }
            .wallet-action:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
            .wallet-action.add { background: linear-gradient(180deg, #a6ffb0 0%, #3fc152 50%, #1f8a30 100%); color: #052b0b; box-shadow: 0 3px 0 #135e1e, 0 0 14px rgba(125, 255, 138, .35); }
            .wallet-action.withdraw { background: linear-gradient(180deg, #fff2b0 0%, #ffd65c 40%, #e39a14 100%); color: #3a1600; box-shadow: 0 3px 0 #a5650a, 0 0 14px rgba(255, 214, 92, .35); }
            button.wallet-action { border: 0; font: inherit; font-size: 15px; font-weight: 800; cursor: pointer; }
            .wagering-line { display: flex; justify-content: space-between; gap: 10px; margin-top: 10px; padding: 7px 12px; border-radius: 12px; border: 1px dashed rgba(255, 211, 107, .6); background: rgba(0, 0, 0, .35); font-size: 13px; color: var(--text-soft); }
            .wagering-line b { color: #ffd36b; font-variant-numeric: tabular-nums; }
            @keyframes balance-shine { 0%, 60% { left: -60%; } 100% { left: 130%; } }

            /* Sections */
            .wallet-section { margin-top: 22px; }
            .wallet-section-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 10px; }
            .wallet-section h3 { font-size: 16px; color: var(--gold-2); }
            .wallet-section-head span { font-size: 12px; color: var(--text-soft); opacity: .75; }
            .wallet-empty { padding: 18px 12px; border-radius: 14px; border: 1px dashed rgba(245, 200, 66, .35); font-size: 13px; text-align: center; color: var(--text-soft); opacity: .85; }

            /* Requests */
            .request-list { list-style: none; display: grid; gap: 6px; margin: 0; padding: 0; }
            .request-list li { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 12px; border-radius: 12px; border: 1px solid rgba(245, 200, 66, .22); background: rgba(0, 0, 0, .3); font-size: 13px; color: var(--text-soft); }
            .request-list .info { display: grid; min-width: 0; }
            .request-list .info > span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
            .request-list .meta { font-size: 11.5px; opacity: .7; }
            .request-list .right { display: grid; justify-items: end; flex-shrink: 0; font-weight: 800; color: var(--cream); font-variant-numeric: tabular-nums; }
            .request-badge { margin-top: 2px; padding: 1px 8px; border-radius: 999px; font-size: 10.5px; font-weight: 700; }
            .request-badge.pending { background: rgba(255, 211, 107, .16); color: #ffd36b; }
            .request-badge.approved { background: rgba(125, 255, 138, .14); color: #7dff8a; }
            .request-badge.rejected { background: rgba(255, 138, 138, .14); color: #ff8a8a; }

            /* History tabs */
            .history-tabs { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; margin-bottom: 12px; padding: 4px; border-radius: 14px; border: 1px solid rgba(245, 200, 66, .3); background: rgba(0, 0, 0, .35); }
            .history-tab { display: grid; place-items: center; min-height: 38px; padding: 0 4px; border-radius: 10px; font-size: 13px; font-weight: 700; text-align: center; color: var(--text-soft); text-decoration: none; transition: background .15s, color .15s; }
            .history-tab:hover { background: rgba(245, 200, 66, .12); }
            .history-tab:focus-visible { outline: 2px solid #fff; outline-offset: 1px; }
            .history-tab.is-active { background: linear-gradient(180deg, #fff2b0 0%, #ffd65c 40%, #e39a14 100%); color: #3a1600; box-shadow: 0 2px 0 #a5650a; }

            /* History */
            .history-day { margin: 14px 2px 6px; font-size: 11.5px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: var(--cream); opacity: .7; }
            .history-day:first-of-type { margin-top: 0; }
            .history-list { list-style: none; display: grid; gap: 1px; margin: 0; padding: 0; overflow: hidden; border-radius: 14px; border: 1px solid rgba(245, 200, 66, .25); background: rgba(245, 200, 66, .12); }
            .history-list li { display: flex; align-items: center; gap: 12px; padding: 10px 12px; background: #2c0406; }
            .history-icon { display: grid; place-items: center; flex-shrink: 0; width: 36px; height: 36px; border-radius: 50%; }
            .history-icon svg { width: 18px; height: 18px; fill: none; stroke: currentColor; stroke-width: 2.6; stroke-linecap: round; stroke-linejoin: round; }
            .history-icon.credit { background: rgba(125, 255, 138, .14); color: #7dff8a; }
            .history-icon.debit { background: rgba(255, 138, 138, .14); color: #ff8a8a; }
            .history-text { display: grid; flex: 1; min-width: 0; }
            .history-text b { font-size: 14px; font-weight: 600; color: #fff; }
            .history-text span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 11.5px; color: var(--text-soft); opacity: .72; }
            .history-amount { display: grid; justify-items: end; flex-shrink: 0; font-size: 15px; font-weight: 800; font-variant-numeric: tabular-nums; }
            .history-amount.credit { color: #7dff8a; }
            .history-amount.debit { color: #ff8a8a; }
            .history-amount small { font-size: 11px; font-weight: 500; color: var(--text-soft); opacity: .65; }
            .wallet-pager { display: flex; justify-content: space-between; margin-top: 12px; font-size: 13px; }
            .wallet-pager a, .wallet-back { color: var(--gold-2); }

            @media (prefers-reduced-motion: reduce) {
                .balance-hero::after { animation: none; }
            }
        </style>
    </x-slot:styles>

    {{-- <p class="wallet-banner" role="note">
        <b>Educational demo.</b> No real money: every amount here is a demo coin. Nothing is ever paid in or out.
    </p> --}}

    @if (session('status') && ! session('depositSubmitted'))
        <p class="wallet-status" role="status">{{ session('status') }}</p>
    @endif

    <section class="balance-hero" aria-labelledby="balanceLabel">
        <div class="balance-top">
            <span class="balance-label" id="balanceLabel">Total balance</span>
            {{-- <span class="balance-chip">Demo coins</span> --}}
        </div>
        <p class="balance-amount"><small>₹</small>{{ number_format($player->balance) }}</p>
        <p class="balance-owner">{{ $player->name }}</p>

        @if ($player->hasPendingWagering())
            <p class="wagering-line"><span>Wagering left (bet to unlock withdraw)</span><b>₹{{ number_format($player->wagering_remaining) }}</b></p>
        @endif

        <div class="balance-actions">
            <a class="wallet-action add" href="{{ route('wallet.deposits.create') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 8 V16 M8 12 H16"/></svg>
                <span>Add Money</span>
            </a>
            @if ($player->hasPendingWagering())
                <button type="button" class="wallet-action withdraw" aria-haspopup="dialog" data-open-wagering-dialog>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4 V15 M7.5 10.5 L12 15 L16.5 10.5"/><path d="M4.5 19.5 H19.5"/></svg>
                    <span>Withdraw</span>
                </button>
            @else
                <a class="wallet-action withdraw" href="{{ route('wallet.withdrawals.create') }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4 V15 M7.5 10.5 L12 15 L16.5 10.5"/><path d="M4.5 19.5 H19.5"/></svg>
                    <span>Withdraw</span>
                </a>
            @endif
        </div>
    </section>

    <section class="wallet-section" aria-labelledby="historyHeading">
        <div class="wallet-section-head">
            <h3 id="historyHeading">History</h3>
            @if ($historyItems->total() > 0)
                <span>{{ number_format($historyItems->total()) }} {{ Str::plural($itemNouns[$selectedHistory], $historyItems->total()) }}</span>
            @endif
        </div>

        <nav class="history-tabs" aria-label="Choose which history to see">
            @foreach ($historyTabs as $historyKey => $historyLabel)
                <a @class(['history-tab', 'is-active' => $historyKey === $selectedHistory]) href="{{ route('wallet', $historyKey === 'all' ? [] : ['history' => $historyKey]) }}"@if ($historyKey === $selectedHistory) aria-current="page"@endif>{{ $historyLabel }}</a>
            @endforeach
        </nav>

        @if ($historyItems->isEmpty())
            <p class="wallet-empty">{{ $emptyMessages[$selectedHistory] }}</p>
        @elseif ($selectedHistory === 'bets')
            <x-bet-list :bets="$historyItems" />
        @elseif ($selectedHistory === 'deposits' || $selectedHistory === 'withdrawals')
            <ul class="request-list">
                @foreach ($historyItems as $moneyRequest)
                    <li>
                        <span class="info">
                            <span>{{ $selectedHistory === 'deposits' ? 'UTR '.$moneyRequest->utr : 'To '.$moneyRequest->payoutTarget() }}</span>
                            <span class="meta">
                                {{ $moneyRequest->created_at->format('d M, h:i A') }}
                                @if ($selectedHistory === 'deposits' && $moneyRequest->bonus_amount > 0) · +₹{{ number_format($moneyRequest->bonus_amount) }} bonus ({{ $moneyRequest->coupon_code }}) @endif
                                @if ($moneyRequest->admin_note) · {{ $moneyRequest->admin_note }} @endif
                            </span>
                        </span>
                        <span class="right">
                            {{ $selectedHistory === 'deposits' ? '+' : '−' }}₹{{ number_format($moneyRequest->amount) }}
                            <span class="request-badge {{ $moneyRequest->status->value }}">{{ $requestStatusLabels[$moneyRequest->status->value] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @else
            @foreach ($transactionsByDay as $dayLabel => $dayTransactions)
                <h4 class="history-day">{{ $dayLabel }}</h4>
                <ul class="history-list">
                    @foreach ($dayTransactions as $transaction)
                        @php($isCredit = $transaction->amount > 0)
                        <li>
                            <span @class(['history-icon', 'credit' => $isCredit, 'debit' => ! $isCredit]) aria-hidden="true">
                                <svg viewBox="0 0 24 24">{!! $isCredit ? '<path d="M17 7 L7 17 M7 9 V17 H15"/>' : '<path d="M7 17 L17 7 M9 7 H17 V15"/>' !!}</svg>
                            </span>
                            <span class="history-text">
                                <b>{{ $transaction->type->label() }}</b>
                                <span>{{ $transaction->description }} · {{ $transaction->created_at->format('h:i A') }}</span>
                            </span>
                            <span @class(['history-amount', 'credit' => $isCredit, 'debit' => ! $isCredit])>
                                {{ $isCredit ? '+' : '−' }}₹{{ number_format(abs($transaction->amount)) }}
                                <small>Bal ₹{{ number_format($transaction->balance_after) }}</small>
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endforeach
        @endif

        @if ($historyItems->hasPages())
            <div class="wallet-pager">
                @if ($historyItems->previousPageUrl())
                    <a href="{{ $historyItems->previousPageUrl() }}">&larr; Newer</a>
                @else
                    <span></span>
                @endif
                @if ($historyItems->nextPageUrl())
                    <a href="{{ $historyItems->nextPageUrl() }}">Older &rarr;</a>
                @endif
            </div>
        @endif
    </section>

    <p class="switch-link">
        <a class="wallet-back" href="{{ route('jhindi-mindi') }}">&larr; Back to the game</a>
    </p>

    @if ($player->hasPendingWagering())
        <x-wagering-dialog :player="$player" />
    @endif

    @if (session('depositSubmitted'))
        <x-wallet-dialog id="depositSuccess" title="Request Sent!" :amount="'₹'.number_format(session('depositSubmitted.amount'))" note="The coins will be added to your wallet as soon as the admin checks your UTR. Demo coins only." success open-on-load>
            <li><span>Account</span><b>{{ $player->name }}</b></li>
            <li><span>UTR</span><b>{{ session('depositSubmitted.utr') }}</b></li>
            @if (session('depositSubmitted.bonus_amount') > 0)
                <li><span>Coupon {{ session('depositSubmitted.coupon_code') }}</span><b class="receive">+₹{{ number_format(session('depositSubmitted.bonus_amount')) }} bonus</b></li>
            @endif
            <li><span>Status</span><b class="pending">Waiting for approval</b></li>

            <x-slot:actions>
                <button type="button" class="btn-gold" data-close-dialog><span>OK</span></button>
            </x-slot:actions>
        </x-wallet-dialog>
    @endif
</x-auth.layout>
