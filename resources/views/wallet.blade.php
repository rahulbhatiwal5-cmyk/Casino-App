@php
    /*
     * A fake, QR-looking pattern so the "scan & pay" step can be practised without any real payment details.
     */
    $qrSize = 25;
    $isFinder = fn (int $row, int $column): bool => ($row < 7 || $row >= $qrSize - 7) && $column < 7 || $row < 7 && $column >= $qrSize - 7;
    $qrModules = [];
    mt_srand(crc32('jhindi-mindi-demo'));
    for ($row = 0; $row < $qrSize; $row++) {
        for ($column = 0; $column < $qrSize; $column++) {
            if (! $isFinder($row, $column) && mt_rand(0, 1) === 1) {
                $qrModules[] = [$column, $row];
            }
        }
    }
    mt_srand();

    $statusColors = ['pending' => '#ffd36b', 'approved' => '#7dff8a', 'rejected' => '#ff8a8a'];
@endphp

<x-auth.layout title="Wallet" heading="Add Money" subtitle="Balance: ₹{{ number_format($player->balance) }}">
    <x-slot:styles>
        <style>
            .wallet-banner { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; border: 1px dashed #ffb347; background: rgba(0, 0, 0, .4); color: #ffd9a0; font-size: 12.5px; text-align: center; line-height: 1.4; }
            .wallet-banner b { color: #ffe14d; }
            .wallet-status { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; background: rgba(40, 120, 50, .35); border: 1px solid #7dff8a; color: #d7ffd9; font-size: 14px; text-align: center; }
            .wallet-step { margin: 4px 0 10px; font-size: 15px; font-weight: 600; color: var(--cream); }
            .qr-box { display: grid; justify-items: center; gap: 8px; margin-bottom: 18px; }
            .qr-box svg { width: 168px; height: 168px; padding: 10px; border-radius: 12px; background: #fff; }
            .qr-box .upi { font-size: 13px; color: var(--text-soft); text-align: center; }
            .qr-box .upi b { color: var(--gold-2); }
            .wallet-section { margin-top: 22px; }
            .wallet-section h3 { margin-bottom: 8px; font-size: 15px; color: var(--gold-2); }
            .wallet-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
            .wallet-list li { display: flex; justify-content: space-between; gap: 10px; padding: 8px 10px; border-radius: 10px; background: rgba(0, 0, 0, .3); font-size: 13px; color: var(--text-soft); }
            .wallet-list .meta { display: block; font-size: 11.5px; opacity: .75; }
            .wallet-list .amount { font-weight: 800; white-space: nowrap; }
            .wallet-list .credit { color: #7dff8a; }
            .wallet-list .debit { color: #ff8a8a; }
            .wallet-empty { font-size: 13px; color: var(--text-soft); opacity: .8; }
            .wallet-pager { display: flex; justify-content: space-between; margin-top: 10px; font-size: 13px; }
            .wallet-pager a, .wallet-back { color: var(--gold-2); }
        </style>
    </x-slot:styles>

    <p class="wallet-banner" role="note">
        <b>Educational demo.</b> No real money. Don't pay anyone: the QR code below is a fake pattern,
        just enter any 12 digit number as the UTR and an admin can approve it to add demo coins.
    </p>

    @if (session('status'))
        <p class="wallet-status" role="status">{{ session('status') }}</p>
    @endif

    <p class="wallet-step">Step 1 · Scan &amp; pay</p>
    <div class="qr-box">
        <svg viewBox="0 0 {{ $qrSize }} {{ $qrSize }}" shape-rendering="crispEdges" role="img" aria-label="Demo QR code (not a real payment code)">
            @foreach ([[0, 0], [$qrSize - 7, 0], [0, $qrSize - 7]] as [$finderX, $finderY])
                <rect x="{{ $finderX }}" y="{{ $finderY }}" width="7" height="7" fill="#111"/>
                <rect x="{{ $finderX + 1 }}" y="{{ $finderY + 1 }}" width="5" height="5" fill="#fff"/>
                <rect x="{{ $finderX + 2 }}" y="{{ $finderY + 2 }}" width="3" height="3" fill="#111"/>
            @endforeach
            @foreach ($qrModules as [$moduleX, $moduleY])
                <rect x="{{ $moduleX }}" y="{{ $moduleY }}" width="1" height="1" fill="#111"/>
            @endforeach
        </svg>
        <p class="upi">UPI ID: <b>demo@upi</b> (not real)</p>
    </div>

    <p class="wallet-step">Step 2 · Enter the amount &amp; UTR number</p>
    <form method="POST" action="{{ route('wallet.deposits.store') }}" class="auth-form">
        @csrf

        <x-auth.field icon="rupee" name="amount" type="number" placeholder="Amount (₹{{ $minDeposit }} – ₹{{ number_format($maxDeposit) }})" inputmode="numeric" min="{{ $minDeposit }}" max="{{ $maxDeposit }}" step="1" required />

        <x-auth.field icon="hash" name="utr" placeholder="12 digit UTR number" inputmode="numeric" maxlength="14" autocomplete="off" required />

        <button type="submit" class="btn-gold">
            <x-auth.icon name="rupee" />
            <span>Submit for approval</span>
        </button>
    </form>

    <section class="wallet-section">
        <h3>Recent add money requests</h3>
        @if ($depositRequests->isEmpty())
            <p class="wallet-empty">No requests yet.</p>
        @else
            <ul class="wallet-list">
                @foreach ($depositRequests as $depositRequest)
                    <li>
                        <span>
                            UTR {{ $depositRequest->utr }}
                            <span class="meta">
                                {{ $depositRequest->created_at->diffForHumans() }}
                                @if ($depositRequest->admin_note) · {{ $depositRequest->admin_note }} @endif
                            </span>
                        </span>
                        <span class="amount" style="color: {{ $statusColors[$depositRequest->status->value] }}">
                            ₹{{ number_format($depositRequest->amount) }} · {{ ucfirst($depositRequest->status->value) }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="wallet-section">
        <h3>Wallet history</h3>
        @if ($transactions->isEmpty())
            <p class="wallet-empty">No transactions yet.</p>
        @else
            <ul class="wallet-list">
                @foreach ($transactions as $transaction)
                    <li>
                        <span>
                            {{ $transaction->type->label() }}
                            <span class="meta">{{ $transaction->description }} · {{ $transaction->created_at->format('d M, h:i A') }}</span>
                        </span>
                        <span @class(['amount', 'credit' => $transaction->amount > 0, 'debit' => $transaction->amount < 0])>
                            {{ $transaction->amount > 0 ? '+' : '−' }}₹{{ number_format(abs($transaction->amount)) }}
                        </span>
                    </li>
                @endforeach
            </ul>

            <div class="wallet-pager">
                @if ($transactions->previousPageUrl())
                    <a href="{{ $transactions->previousPageUrl() }}">&larr; Newer</a>
                @else
                    <span></span>
                @endif
                @if ($transactions->nextPageUrl())
                    <a href="{{ $transactions->nextPageUrl() }}">Older &rarr;</a>
                @endif
            </div>
        @endif
    </section>

    <p class="switch-link">
        <a class="wallet-back" href="{{ route('jhindi-mindi') }}">&larr; Back to the game</a>
    </p>
</x-auth.layout>
