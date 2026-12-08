@php
    $statusColors = ['pending' => '#ffd36b', 'approved' => '#7dff8a', 'rejected' => '#ff8a8a'];
    $withdrawalStatusLabels = ['pending' => 'On hold', 'approved' => 'Approved (demo)', 'rejected' => 'Rejected · refunded'];
@endphp

<x-auth.layout title="Withdraw" heading="Withdraw" subtitle="Balance: ₹{{ number_format($player->balance) }}" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .page-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 12px; padding: 5px 12px 5px 8px; border-radius: 999px; border: 1px solid rgba(245, 200, 66, .55); background: rgba(0, 0, 0, .3); color: var(--gold-2); font-size: 13px; font-weight: 600; text-decoration: none; }
            .page-back svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2.6; stroke-linecap: round; stroke-linejoin: round; }
            .page-back:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; }
            .wallet-banner { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; border: 1px dashed #ffb347; background: rgba(0, 0, 0, .4); color: #ffd9a0; font-size: 12.5px; text-align: center; line-height: 1.4; }
            .wallet-banner b { color: #ffe14d; }
            .wallet-status { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; background: rgba(40, 120, 50, .35); border: 1px solid #7dff8a; color: #d7ffd9; font-size: 14px; text-align: center; }
            .wallet-step { margin: 4px 0 10px; font-size: 15px; font-weight: 600; color: var(--cream); }
            .wallet-hint { margin: -4px 0 12px; font-size: 12.5px; color: var(--text-soft); opacity: .85; }
            .wallet-hint b { color: var(--gold-2); }
            .withdraw-hold { margin-bottom: 14px; padding: 10px 12px; border-radius: 12px; border: 1px solid #ffd36b; background: rgba(255, 211, 107, .1); font-size: 13.5px; line-height: 1.45; color: var(--text-soft); }
            .withdraw-hold b { color: #ffd36b; }
            .wallet-section { margin-top: 22px; }
            .wallet-section h3 { margin-bottom: 8px; font-size: 15px; color: var(--gold-2); }
            .wallet-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
            .wallet-list li { display: flex; justify-content: space-between; gap: 10px; padding: 8px 10px; border-radius: 10px; background: rgba(0, 0, 0, .3); font-size: 13px; color: var(--text-soft); }
            .wallet-list .meta { display: block; font-size: 11.5px; opacity: .75; }
            .wallet-list .amount { font-weight: 800; white-space: nowrap; text-align: right; }
            .wallet-empty { font-size: 13px; color: var(--text-soft); opacity: .8; }
        </style>
    </x-slot:styles>

    <a class="page-back" href="{{ route('wallet') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5 L8 12 L15 19"/></svg>
        Wallet
    </a>

    <p class="wallet-banner" role="note">
        <b>Educational demo.</b> Withdrawals are simulated: <b>no real money is ever paid out</b>, so don't enter your real UPI ID.
    </p>

    @if (session('status'))
        <p class="wallet-status" role="status">{{ session('status') }}</p>
    @endif

    @if ($pendingWithdrawal)
        <p class="withdraw-hold" role="status">
            <b>₹{{ number_format($pendingWithdrawal->amount) }} is on hold</b> for your withdrawal to {{ $pendingWithdrawal->upi_id }}.
            The admin will review it soon. If it is rejected, the coins come back to your balance.
            You can ask for another withdrawal after this one is reviewed.
        </p>
    @else
        <p class="wallet-step">Withdraw demo coins</p>
        <p class="wallet-hint">
            You can withdraw up to <b>₹{{ number_format(min($player->balance, $maxWithdrawal)) }}</b>
            (₹{{ $minWithdrawal }} – ₹{{ number_format($maxWithdrawal) }} per request). The coins leave your balance straight away and wait for the admin.
        </p>

        <form method="POST" action="{{ route('wallet.withdrawals.store') }}" class="auth-form">
            @csrf

            <x-auth.field icon="rupee" name="amount" type="number" placeholder="Amount (₹{{ $minWithdrawal }} – ₹{{ number_format($maxWithdrawal) }})" inputmode="numeric" min="{{ $minWithdrawal }}" max="{{ $maxWithdrawal }}" step="1" required />

            <x-auth.field icon="at" name="upi_id" placeholder="UPI ID, e.g. yourname@demo (not used)" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false" required />

            <button type="submit" class="btn-gold" @disabled($player->balance < $minWithdrawal)>
                <x-auth.icon name="bank" />
                <span>Request withdrawal</span>
            </button>
        </form>

        @if ($player->balance < $minWithdrawal)
            <p class="wallet-hint" style="margin-top: 10px">You need at least ₹{{ $minWithdrawal }} in your balance to withdraw.</p>
        @endif
    @endif

    <section class="wallet-section">
        <h3>Recent withdrawals</h3>
        @if ($withdrawalRequests->isEmpty())
            <p class="wallet-empty">No withdrawals yet.</p>
        @else
            <ul class="wallet-list">
                @foreach ($withdrawalRequests as $withdrawalRequest)
                    <li>
                        <span>
                            To {{ $withdrawalRequest->upi_id }}
                            <span class="meta">
                                {{ $withdrawalRequest->created_at->diffForHumans() }}
                                @if ($withdrawalRequest->admin_note) · {{ $withdrawalRequest->admin_note }} @endif
                            </span>
                        </span>
                        <span class="amount" style="color: {{ $statusColors[$withdrawalRequest->status->value] }}">
                            ₹{{ number_format($withdrawalRequest->amount) }}
                            <span class="meta">{{ $withdrawalStatusLabels[$withdrawalRequest->status->value] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</x-auth.layout>
