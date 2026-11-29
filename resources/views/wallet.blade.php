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
    $withdrawalStatusLabels = ['pending' => 'On hold', 'approved' => 'Approved (demo)', 'rejected' => 'Rejected · refunded'];

    /** @var array<string, string> $tabs */
    $tabs = ['add' => 'Add Money', 'withdraw' => 'Withdraw'];
@endphp

<x-auth.layout title="Wallet" heading="Wallet" subtitle="Balance: ₹{{ number_format($player->balance) }}" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .wallet-banner { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; border: 1px dashed #ffb347; background: rgba(0, 0, 0, .4); color: #ffd9a0; font-size: 12.5px; text-align: center; line-height: 1.4; }
            .wallet-banner b { color: #ffe14d; }
            .wallet-status { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; background: rgba(40, 120, 50, .35); border: 1px solid #7dff8a; color: #d7ffd9; font-size: 14px; text-align: center; }
            .wallet-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-bottom: 16px; padding: 4px; border-radius: 14px; border: 1.5px solid rgba(245, 200, 66, .45); background: rgba(0, 0, 0, .35); }
            .wallet-tab { padding: 9px 0; border-radius: 10px; text-align: center; text-decoration: none; font-size: 15px; font-weight: 800; color: var(--text-soft); }
            .wallet-tab[aria-current="page"] { background: linear-gradient(180deg, #fff2b0 0%, #ffd65c 40%, #e39a14 100%); color: #3a1600; box-shadow: 0 2px 0 #a5650a; }
            .wallet-tab:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; }
            .wallet-step { margin: 4px 0 10px; font-size: 15px; font-weight: 600; color: var(--cream); }

            /* Add money: step indicator */
            .deposit-steps { list-style: none; display: flex; align-items: center; gap: 8px; margin: 0 4px 16px; padding: 0; font-size: 12.5px; font-weight: 600; color: var(--text-soft); }
            .deposit-steps li { display: flex; align-items: center; gap: 6px; opacity: .65; }
            .deposit-steps li.is-active, .deposit-steps li.is-done { opacity: 1; }
            .deposit-steps li.is-active { color: var(--gold-2); }
            .deposit-steps .dot { display: grid; place-items: center; width: 24px; height: 24px; border-radius: 50%; border: 1.5px solid rgba(245, 200, 66, .6); background: rgba(0, 0, 0, .35); font-size: 12px; font-weight: 800; }
            .deposit-steps .is-active .dot { border-color: transparent; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; box-shadow: 0 0 10px rgba(255, 214, 92, .6); }
            .deposit-steps .is-done .dot { border-color: transparent; background: linear-gradient(180deg, #8dff97, #2fa53c); color: #06320c; }
            .deposit-steps .line { flex: 1; height: 2px; border-radius: 2px; background: linear-gradient(90deg, rgba(245, 200, 66, .7), rgba(245, 200, 66, .15)); opacity: 1; }

            /* Add money: step 1 */
            .deposit-label { display: block; margin: 0 4px 6px; font-size: 12.5px; font-weight: 600; letter-spacing: .03em; color: var(--cream); }
            .deposit-hint { margin: 5px 4px 0; font-size: 11.5px; color: var(--text-soft); opacity: .8; }
            .deposit-form .field input:disabled { opacity: 1; color: #fff; -webkit-text-fill-color: #fff; font-weight: 600; cursor: default; }
            .deposit-form .field:has(input:disabled) { background: rgba(0, 0, 0, .25); }
            .deposit-form input[type="number"] { -moz-appearance: textfield; appearance: textfield; }
            .deposit-form input[type="number"]::-webkit-inner-spin-button, .deposit-form input[type="number"]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
            .quick-amounts { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; }
            .quick-amount { padding: 8px 0; border-radius: 10px; border: 1.5px solid rgba(245, 200, 66, .55); background: rgba(0, 0, 0, .35); color: var(--gold-2); font: inherit; font-size: 12.5px; font-weight: 800; cursor: pointer; transition: transform .12s, background .12s; }
            .quick-amount:hover { transform: translateY(-1px); }
            .quick-amount[aria-pressed="true"] { border-color: transparent; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; }
            .quick-amount:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; }
            .deposit-form .btn-gold .icon { width: 26px; height: 26px; }

            /* Add money: step 2 */
            .deposit-summary { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; padding: 10px 14px; border-radius: 14px; border: 1.5px solid rgba(245, 200, 66, .6); background: linear-gradient(180deg, rgba(122, 26, 20, .6), rgba(0, 0, 0, .35)); }
            .deposit-summary span { display: grid; min-width: 0; }
            .deposit-summary small { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 12px; color: var(--text-soft); }
            .deposit-summary b { font-size: 24px; line-height: 1.15; color: var(--gold-2); font-variant-numeric: tabular-nums; }
            .deposit-summary a { flex-shrink: 0; padding: 5px 12px; border-radius: 999px; border: 1px solid rgba(245, 200, 66, .6); color: var(--gold-2); font-size: 12.5px; font-weight: 600; text-decoration: none; }

            /* Success popup after submitting a request */
            .deposit-success { width: min(360px, calc(100% - 32px)); margin: auto; padding: 0; border: 0; background: transparent; color: #fff; overflow: visible; }
            .deposit-success::backdrop { background: rgba(10, 0, 0, .75); }
            .deposit-success-card { position: relative; padding: 26px 20px 20px; border-radius: 22px; border: 2px solid var(--gold-2); background: radial-gradient(ellipse 80% 55% at 50% 0%, #7a1a14 0%, transparent 70%), linear-gradient(180deg, #4a0a0b 0%, #2b0506 60%, #1a0203 100%); box-shadow: 0 20px 60px rgba(0, 0, 0, .6), inset 0 0 0 3px #3a0608, inset 0 0 0 4px rgba(245, 200, 66, .3); text-align: center; animation: success-pop .45s cubic-bezier(.2, 1.4, .4, 1); }
            .success-check { display: block; width: 78px; height: 78px; margin: -64px auto 8px; border-radius: 50%; background: linear-gradient(180deg, #8dff97, #2fa53c); box-shadow: 0 0 0 5px #2b0506, 0 0 0 7px var(--gold-2), 0 0 26px rgba(125, 255, 138, .6); }
            .success-check path { fill: none; stroke: #fff; stroke-width: 5; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 40; stroke-dashoffset: 40; animation: success-draw .45s .3s ease-out forwards; }
            .deposit-success-card h2 { font-family: 'Lilita One', 'Poppins', sans-serif; font-weight: 400; font-size: 28px; background: linear-gradient(180deg, #fff3a6 10%, #f5c842 50%, #c9860f 90%); -webkit-background-clip: text; background-clip: text; color: transparent; }
            .success-amount { margin: 2px 0 12px; font-size: 34px; font-weight: 800; color: #7dff8a; font-variant-numeric: tabular-nums; text-shadow: 0 0 14px rgba(125, 255, 138, .45); }
            .success-details { list-style: none; display: grid; gap: 6px; margin: 0 0 14px; padding: 0; text-align: left; }
            .success-details li { display: flex; justify-content: space-between; gap: 10px; padding: 8px 12px; border-radius: 10px; background: rgba(0, 0, 0, .35); font-size: 13px; color: var(--text-soft); }
            .success-details b { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--cream); font-variant-numeric: tabular-nums; }
            .success-details .pending { color: #ffd36b; }
            .success-note { margin-bottom: 14px; font-size: 12px; line-height: 1.45; color: #ffd9a0; }
            .deposit-success .btn-gold { margin-top: 0; font-size: 22px; }
            .success-spark { position: absolute; top: 0; left: 50%; width: 8px; height: 8px; border-radius: 2px; background: var(--spark-color); opacity: 0; animation: success-spark 1s .35s ease-out forwards; }
            @keyframes success-pop { from { transform: scale(.6); opacity: 0; } }
            @keyframes success-draw { to { stroke-dashoffset: 0; } }
            @keyframes success-spark { 0% { opacity: 1; transform: translate(-50%, 0) rotate(var(--spark-angle)) translateY(0); } 100% { opacity: 0; transform: translate(-50%, 0) rotate(var(--spark-angle)) translateY(-90px); } }
            @media (prefers-reduced-motion: reduce) {
                .deposit-success-card, .success-spark { animation: none; }
                .success-check path { animation: none; stroke-dashoffset: 0; }
            }
            .wallet-hint { margin: -4px 0 12px; font-size: 12.5px; color: var(--text-soft); opacity: .85; }
            .wallet-hint b { color: var(--gold-2); }
            .qr-box { display: grid; justify-items: center; gap: 8px; margin-bottom: 18px; }
            .qr-box svg { width: 168px; height: 168px; padding: 10px; border-radius: 12px; background: #fff; }
            .qr-box .qr-demo-image { width: 168px; height: 168px; border-radius: 12px; background: #fff; }
            .qr-box .upi { font-size: 13px; color: var(--text-soft); text-align: center; }
            .qr-box .upi b { color: var(--gold-2); }
            .withdraw-hold { margin-bottom: 14px; padding: 10px 12px; border-radius: 12px; border: 1px solid #ffd36b; background: rgba(255, 211, 107, .1); font-size: 13.5px; line-height: 1.45; color: var(--text-soft); }
            .withdraw-hold b { color: #ffd36b; }
            .wallet-section { margin-top: 22px; }
            .wallet-section h3 { margin-bottom: 8px; font-size: 15px; color: var(--gold-2); }
            .wallet-list { list-style: none; padding: 0; margin: 0; display: grid; gap: 6px; }
            .wallet-list li { display: flex; justify-content: space-between; gap: 10px; padding: 8px 10px; border-radius: 10px; background: rgba(0, 0, 0, .3); font-size: 13px; color: var(--text-soft); }
            .wallet-list .meta { display: block; font-size: 11.5px; opacity: .75; }
            .wallet-list .amount { font-weight: 800; white-space: nowrap; text-align: right; }
            .wallet-list .credit { color: #7dff8a; }
            .wallet-list .debit { color: #ff8a8a; }
            .wallet-empty { font-size: 13px; color: var(--text-soft); opacity: .8; }
            .wallet-pager { display: flex; justify-content: space-between; margin-top: 10px; font-size: 13px; }
            .wallet-pager a, .wallet-back { color: var(--gold-2); }
        </style>
    </x-slot:styles>

    <p class="wallet-banner" role="note">
        <b>Educational demo.</b> No real money. Don't pay anyone: the QR picture is a fake that can't be scanned, just enter any 12 digit
        number as the UTR. Withdrawals are simulated too: <b>no real money is ever paid out</b>, so don't enter your real UPI ID.
    </p>

    @if (session('status') && ! session('depositSubmitted'))
        <p class="wallet-status" role="status">{{ session('status') }}</p>
    @endif

    <nav class="wallet-tabs" aria-label="Wallet actions">
        @foreach ($tabs as $tabKey => $tabLabel)
            <a class="wallet-tab" href="{{ route('wallet', ['tab' => $tabKey]) }}"@if ($activeTab === $tabKey) aria-current="page"@endif>{{ $tabLabel }}</a>
        @endforeach
    </nav>

    @if ($activeTab === 'add')
        <ol class="deposit-steps" aria-label="Add money steps">
            <li @class(['is-active' => $depositStep === 'amount', 'is-done' => $depositStep === 'pay']) @if ($depositStep === 'amount') aria-current="step" @endif>
                <span class="dot">{!! $depositStep === 'pay' ? '&#10003;' : '1' !!}</span>Amount
            </li>
            <li class="line" aria-hidden="true"></li>
            <li @class(['is-active' => $depositStep === 'pay']) @if ($depositStep === 'pay') aria-current="step" @endif>
                <span class="dot">2</span>Pay &amp; UTR
            </li>
        </ol>

        @if ($depositStep === 'amount')
            <form method="GET" action="{{ route('wallet') }}" class="auth-form deposit-form">
                <input type="hidden" name="tab" value="add">
                <input type="hidden" name="step" value="pay">

                <div>
                    <span class="deposit-label">Account name</span>
                    <x-auth.field icon="user" name="account_name" placeholder="Account name" :value="$player->name" disabled />
                </div>

                <div>
                    <span class="deposit-label">How much do you want to add?</span>
                    <x-auth.field icon="rupee" name="amount" type="number" placeholder="Enter amount" :value="$depositAmount" inputmode="numeric" min="{{ $minDeposit }}" max="{{ $maxDeposit }}" step="1" required autofocus data-deposit-amount />
                    <p class="deposit-hint">Min ₹{{ number_format($minDeposit) }} · Max ₹{{ number_format($maxDeposit) }}</p>
                </div>

                <div class="quick-amounts" role="group" aria-label="Quick amounts">
                    @foreach ($quickDepositAmounts as $quickAmount)
                        <button type="button" class="quick-amount" data-quick-amount="{{ $quickAmount }}" aria-pressed="false">₹{{ number_format($quickAmount) }}</button>
                    @endforeach
                </div>

                <button type="submit" class="btn-gold">
                    <span>Next</span>
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12 H19 M13 6 L19 12 L13 18"/></svg>
                </button>
            </form>
        @else
            <div class="deposit-summary">
                <span>
                    <small>Adding to {{ $player->name }}</small>
                    <b>₹{{ number_format($depositAmount) }}</b>
                </span>
                <a href="{{ route('wallet', ['amount' => $depositAmount]) }}">Change</a>
            </div>

            <p class="wallet-step">Scan &amp; pay ₹{{ number_format($depositAmount) }}</p>
            <div class="qr-box">
                @if ($depositQrUrl)
                    <img class="qr-demo-image" src="{{ $depositQrUrl }}" width="240" height="240" alt="Demo QR picture, blurred and stamped DEMO, do not pay">
                @else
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
                @endif
                <p class="upi">UPI ID: <b>demo@upi</b> (not real)</p>
            </div>

            <form method="POST" action="{{ route('wallet.deposits.store') }}" class="auth-form">
                @csrf
                <input type="hidden" name="amount" value="{{ $depositAmount }}">
                @error('amount')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <div>
                    <span class="deposit-label">UTR / reference number</span>
                    <x-auth.field icon="hash" name="utr" placeholder="12 digit UTR number" inputmode="numeric" maxlength="14" autocomplete="off" required />
                    <p class="deposit-hint">Demo: type any 12 digit number.</p>
                </div>

                <button type="submit" class="btn-gold">
                    <x-auth.icon name="rupee" />
                    <span>Submit request</span>
                </button>
            </form>
        @endif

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
    @else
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
    @endif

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

    @if (session('depositSubmitted'))
        <dialog class="deposit-success" id="depositSuccess" aria-labelledby="depositSuccessTitle" aria-describedby="depositSuccessNote">
            <div class="deposit-success-card">
                <svg class="success-check" viewBox="0 0 52 52" aria-hidden="true"><path d="M14 27 L23 36 L39 18"/></svg>
                @foreach (range(0, 11) as $sparkIndex)
                    <span class="success-spark" aria-hidden="true" style="--spark-color: {{ ['#ffe14d', '#7dff8a', '#ff5a5f', '#5ab0ff'][$sparkIndex % 4] }}; --spark-angle: {{ $sparkIndex * 30 }}deg"></span>
                @endforeach

                <h2 id="depositSuccessTitle">Request Sent!</h2>
                <p class="success-amount">₹{{ number_format(session('depositSubmitted.amount')) }}</p>

                <ul class="success-details">
                    <li><span>Account</span><b>{{ $player->name }}</b></li>
                    <li><span>UTR</span><b>{{ session('depositSubmitted.utr') }}</b></li>
                    <li><span>Status</span><b class="pending">Waiting for approval</b></li>
                </ul>

                <p class="success-note" id="depositSuccessNote">The coins will be added to your wallet as soon as the admin checks your UTR. Demo coins only.</p>

                <button type="button" class="btn-gold" data-close-success>
                    <span>OK</span>
                </button>
            </div>
        </dialog>
    @endif

    <x-slot:scripts>
        <script>
            (() => {
                const amountInput = document.querySelector('[data-deposit-amount]');
                const quickAmountButtons = document.querySelectorAll('[data-quick-amount]');

                const markQuickAmount = () => {
                    quickAmountButtons.forEach((button) => {
                        button.setAttribute('aria-pressed', String(button.dataset.quickAmount === amountInput.value));
                    });
                };

                if (amountInput) {
                    quickAmountButtons.forEach((button) => {
                        button.addEventListener('click', () => {
                            amountInput.value = button.dataset.quickAmount;
                            markQuickAmount();
                            amountInput.focus();
                        });
                    });

                    amountInput.addEventListener('input', markQuickAmount);
                    markQuickAmount();
                }

                const successDialog = document.getElementById('depositSuccess');

                if (successDialog) {
                    successDialog.showModal();
                    successDialog.querySelector('[data-close-success]').addEventListener('click', () => successDialog.close());
                    successDialog.addEventListener('click', (event) => {
                        if (event.target === successDialog) {
                            successDialog.close();
                        }
                    });
                }
            })();
        </script>
    </x-slot:scripts>
</x-auth.layout>
