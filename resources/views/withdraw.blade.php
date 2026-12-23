@use('App\Enums\WithdrawalMethod')
@use('App\Models\WithdrawalRequest')

@php
    $statusColors = ['pending' => '#ffd36b', 'approved' => '#7dff8a', 'rejected' => '#ff8a8a'];
    $withdrawalStatusLabels = ['pending' => 'On hold', 'approved' => 'Approved (demo)', 'rejected' => 'Rejected · refunded'];

    $typedAmount = (int) old('amount', $withdrawAmount);
    $chosenMethod = WithdrawalMethod::tryFrom((string) old('method', $withdrawMethod?->value));
    $methodChoices = [
        ['method' => WithdrawalMethod::Upi, 'icon' => 'at', 'hint' => 'UPI ID, QR optional'],
        ['method' => WithdrawalMethod::Bank, 'icon' => 'bank', 'hint' => 'Account no. + IFSC'],
    ];
@endphp

<x-auth.layout title="Withdraw" heading="Withdraw" subtitle="Balance: ₹{{ number_format($player->balance) }}" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .page-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 12px; padding: 5px 12px 5px 8px; border-radius: 999px; border: 1px solid rgba(245, 200, 66, .55); background: rgba(0, 0, 0, .3); color: var(--gold-2); font-size: 13px; font-weight: 600; text-decoration: none; }
            .page-back svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2.6; stroke-linecap: round; stroke-linejoin: round; }
            .page-back:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; }
            .wallet-banner { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; border: 1px dashed #ffb347; background: rgba(0, 0, 0, .4); color: #ffd9a0; font-size: 12.5px; text-align: center; line-height: 1.4; }
            .wallet-banner b { color: #ffe14d; }
            .wallet-hint { margin: 0 4px; font-size: 12.5px; color: var(--text-soft); opacity: .85; }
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

            /* Step indicator */
            .withdraw-steps { list-style: none; display: flex; align-items: center; gap: 8px; margin: 0 4px 16px; padding: 0; font-size: 12.5px; font-weight: 600; color: var(--text-soft); }
            .withdraw-steps li { display: flex; align-items: center; gap: 6px; opacity: .65; }
            .withdraw-steps li.is-active, .withdraw-steps li.is-done { opacity: 1; }
            .withdraw-steps li.is-active { color: var(--gold-2); }
            .withdraw-steps .dot { display: grid; place-items: center; width: 24px; height: 24px; border-radius: 50%; border: 1.5px solid rgba(245, 200, 66, .6); background: rgba(0, 0, 0, .35); font-size: 12px; font-weight: 800; }
            .withdraw-steps .is-active .dot { border-color: transparent; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; box-shadow: 0 0 10px rgba(255, 214, 92, .6); }
            .withdraw-steps .is-done .dot { border-color: transparent; background: linear-gradient(180deg, #8dff97, #2fa53c); color: #06320c; }
            .withdraw-steps .line { flex: 1; height: 2px; border-radius: 2px; background: linear-gradient(90deg, rgba(245, 200, 66, .7), rgba(245, 200, 66, .15)); opacity: 1; }

            /* Step 1: amount, tax and method */
            .amount-pad { display: grid; justify-items: center; gap: 4px; padding: 18px 14px 14px; border-radius: 18px; border: 1.5px solid var(--gold-line); background: radial-gradient(ellipse 80% 60% at 50% 0%, rgba(255, 200, 80, .18), transparent 70%), linear-gradient(180deg, rgba(38, 2, 4, .85), rgba(60, 4, 8, .65)); box-shadow: inset 0 2px 10px rgba(0, 0, 0, .5); transition: border-color .2s, box-shadow .2s; }
            .amount-pad:focus-within { border-color: #ffd76a; box-shadow: inset 0 2px 10px rgba(0, 0, 0, .5), 0 0 16px rgba(255, 200, 80, .45); }
            .amount-pad.has-error { border-color: #ff7a6b; }
            .amount-pad label { font-size: 12.5px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; color: var(--cream); }
            .amount-entry { display: flex; align-items: baseline; justify-content: center; gap: 4px; width: 100%; }
            .amount-entry span { font-family: 'Lilita One', 'Poppins', sans-serif; font-size: 34px; color: var(--gold-2); }
            .amount-entry input { width: 100%; max-width: 220px; padding: 0; border: 0; outline: 0; background: transparent; color: #fff; font-family: 'Lilita One', 'Poppins', sans-serif; font-size: 44px; line-height: 1.15; text-align: center; font-variant-numeric: tabular-nums; -moz-appearance: textfield; appearance: textfield; }
            .amount-entry input::placeholder { color: rgba(246, 226, 179, .35); }
            .amount-entry input::-webkit-inner-spin-button, .amount-entry input::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
            .amount-limits { font-size: 11.5px; color: var(--text-soft); opacity: .75; }
            .amount-pad .field-error { margin: 2px 0 0; text-align: center; }

            .tax-box { display: grid; gap: 6px; padding: 10px 14px; border-radius: 14px; border: 1px dashed rgba(245, 200, 66, .5); background: rgba(0, 0, 0, .3); font-size: 13.5px; color: var(--text-soft); }
            .tax-box div { display: flex; justify-content: space-between; gap: 10px; }
            .tax-box b { font-variant-numeric: tabular-nums; }
            .tax-box .tax { color: #ff8a8a; }
            .tax-box .receive { padding-top: 6px; border-top: 1px solid rgba(245, 200, 66, .25); font-size: 15px; font-weight: 700; color: #fff; }
            .tax-box .receive b { font-size: 20px; color: #7dff8a; }

            .method-heading { margin: 0 4px -6px; font-size: 12.5px; font-weight: 600; letter-spacing: .03em; color: var(--cream); }
            .method-choices { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 0; padding: 0; border: 0; }
            .method-choice { position: relative; display: grid; justify-items: center; gap: 4px; padding: 14px 8px 12px; border-radius: 16px; border: 1.5px solid rgba(245, 200, 66, .35); background: rgba(0, 0, 0, .3); text-align: center; cursor: pointer; transition: border-color .15s, background .15s, transform .12s; }
            .method-choice:hover { transform: translateY(-1px); }
            .method-choice input { position: absolute; opacity: 0; pointer-events: none; }
            .method-choice .method-icon { display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%; background: rgba(245, 200, 66, .14); color: var(--gold-2); }
            .method-choice .method-icon .icon { width: 24px; height: 24px; }
            .method-choice b { font-size: 15px; color: #fff; }
            .method-choice small { font-size: 11.5px; color: var(--text-soft); opacity: .8; }
            .method-choice .method-tick { position: absolute; top: 8px; right: 8px; display: none; place-items: center; width: 20px; height: 20px; border-radius: 50%; background: linear-gradient(180deg, #8dff97, #2fa53c); color: #06320c; font-size: 12px; font-weight: 800; }
            .method-choice:has(input:checked) { border-color: #ffd76a; background: radial-gradient(ellipse 80% 70% at 50% 0%, rgba(255, 200, 80, .25), transparent 70%), rgba(0, 0, 0, .35); box-shadow: 0 0 14px rgba(255, 200, 80, .35); }
            .method-choice:has(input:checked) .method-icon { background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; }
            .method-choice:has(input:checked) .method-tick { display: grid; }
            .method-choice:has(input:focus-visible) { outline: 2px solid #fff; outline-offset: 2px; }
            .withdraw-form .btn-gold .icon { width: 26px; height: 26px; }

            /* 1 second loader between the two steps */
            .step-loader { position: fixed; z-index: 60; inset: 0; display: grid; place-items: center; align-content: center; gap: 16px; background: rgba(12, 0, 1, .82); backdrop-filter: blur(3px); color: var(--cream); text-align: center; animation: loader-fade .2s ease-out; }
            .step-loader[hidden] { display: none; }
            .step-loader-ring { position: relative; width: 84px; height: 84px; border-radius: 50%; border: 5px solid rgba(245, 200, 66, .18); border-top-color: #ffd65c; border-right-color: #e39a14; animation: loader-spin .8s linear infinite; }
            .step-loader-coin { position: absolute; inset: 12px; display: grid; place-items: center; border-radius: 50%; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; font-family: 'Lilita One', 'Poppins', sans-serif; font-size: 26px; animation: loader-spin .8s linear infinite reverse; }
            .step-loader p { font-size: 16px; font-weight: 600; }
            .step-loader small { display: block; margin-top: 2px; font-size: 13px; font-weight: 500; color: var(--text-soft); opacity: .8; }
            @keyframes loader-spin { to { transform: rotate(360deg); } }
            @keyframes loader-fade { from { opacity: 0; } }

            /* Step 2: details */
            .withdraw-summary { display: grid; gap: 4px; margin-bottom: 14px; padding: 10px 14px; border-radius: 14px; border: 1.5px solid rgba(245, 200, 66, .6); background: linear-gradient(180deg, rgba(122, 26, 20, .6), rgba(0, 0, 0, .35)); font-size: 12.5px; color: var(--text-soft); }
            .withdraw-summary-top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
            .withdraw-summary-top span { display: grid; min-width: 0; }
            .withdraw-summary-top b { font-size: 24px; line-height: 1.15; color: #7dff8a; font-variant-numeric: tabular-nums; }
            .withdraw-summary-top a { flex-shrink: 0; padding: 5px 12px; border-radius: 999px; border: 1px solid rgba(245, 200, 66, .6); color: var(--gold-2); font-size: 12.5px; font-weight: 600; text-decoration: none; }
            .withdraw-summary .tax { color: #ff8a8a; }
            .details-heading { margin: 0 4px -6px; font-size: 15px; font-weight: 700; color: var(--cream); animation: details-reveal .45s cubic-bezier(.2, 1.2, .4, 1); }
            .details-fields { display: grid; gap: 14px; animation: details-reveal .45s cubic-bezier(.2, 1.2, .4, 1); }
            @keyframes details-reveal { from { opacity: 0; transform: translateY(10px); } }

            .qr-picker { display: grid; gap: 8px; padding: 12px; border-radius: 14px; border: 1.5px dashed rgba(245, 200, 66, .45); background: rgba(0, 0, 0, .3); }
            .qr-picker-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; font-size: 13px; font-weight: 600; color: var(--cream); }
            .qr-picker-head small { padding: 2px 8px; border-radius: 999px; background: rgba(245, 200, 66, .14); font-size: 11px; color: var(--gold-2); }
            .qr-picker-button { display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 44px; border-radius: 12px; border: 1.5px solid rgba(245, 200, 66, .6); background: rgba(245, 200, 66, .08); color: var(--gold-2); font-size: 14px; font-weight: 700; cursor: pointer; }
            .qr-picker-button .icon { width: 20px; height: 20px; }
            .qr-picker-button:focus-within { outline: 2px solid #fff; outline-offset: 2px; }
            .qr-picker input[type="file"] { position: absolute; width: 1px; height: 1px; opacity: 0; }
            .qr-preview { display: flex; align-items: center; gap: 10px; }
            .qr-preview[hidden] { display: none; }
            .qr-preview img { width: 64px; height: 64px; border-radius: 10px; object-fit: cover; background: #fff; }
            .qr-preview span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 12.5px; color: var(--text-soft); }
            .qr-preview button { padding: 5px 10px; border-radius: 999px; border: 1px solid #ff8a8a; background: transparent; color: #ff8a8a; font: inherit; font-size: 12px; font-weight: 700; cursor: pointer; }
            .qr-picker .wallet-hint { margin: 0; font-size: 11.5px; }

            @media (prefers-reduced-motion: reduce) {
                .step-loader, .details-heading, .details-fields { animation: none; }
                .step-loader-ring, .step-loader-coin { animation-duration: 2.4s; }
            }
        </style>
    </x-slot:styles>

    <a class="page-back" href="{{ route('wallet') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5 L8 12 L15 19"/></svg>
        Wallet
    </a>

    <p class="wallet-banner" role="note">
        <b>Educational demo.</b> Withdrawals are simulated: <b>no real money is ever paid out</b>, so don't enter your real UPI ID, QR or bank details.
    </p>

    @if ($pendingWithdrawal)
        <p class="withdraw-hold" role="status">
            <b>₹{{ number_format($pendingWithdrawal->amount) }} is on hold</b> for your withdrawal to {{ $pendingWithdrawal->payoutTarget() }}
            (you get ₹{{ number_format($pendingWithdrawal->payout_amount) }} after tax).
            The admin will review it soon. If it is rejected, the full ₹{{ number_format($pendingWithdrawal->amount) }} comes back to your balance.
            You can ask for another withdrawal after this one is reviewed.
        </p>
    @elseif ($player->hasPendingWagering())
        <p class="withdraw-hold" role="status">
            <b>Wagering pending: bet ₹{{ number_format($player->wagering_remaining) }} more</b> to unlock withdrawal.
            Every bet you place lowers it. Minimum withdrawal is ₹{{ number_format($minWithdrawal) }}.
        </p>
        <button type="button" class="btn-gold" aria-haspopup="dialog" data-open-wagering-dialog><span>See Wagering</span></button>
        <x-wagering-dialog :player="$player" open-on-load />
    @else
        <ol class="withdraw-steps" aria-label="Withdraw steps">
            <li @class(['is-active' => $withdrawStep === 'amount', 'is-done' => $withdrawStep === 'details']) @if ($withdrawStep === 'amount') aria-current="step" @endif>
                <span class="dot">{!! $withdrawStep === 'details' ? '&#10003;' : '1' !!}</span>Amount &amp; method
            </li>
            <li class="line" aria-hidden="true"></li>
            <li @class(['is-active' => $withdrawStep === 'details']) @if ($withdrawStep === 'details') aria-current="step" @endif>
                <span class="dot">2</span>Details
            </li>
        </ol>

        @if ($withdrawStep === 'amount')
            <form method="GET" action="{{ route('wallet.withdrawals.create') }}" class="auth-form withdraw-form" data-withdraw-amount-form>
                <input type="hidden" name="step" value="details">

                <div @class(['amount-pad', 'has-error' => $errors->has('amount')])>
                    <label for="amount">Withdraw amount</label>
                    <div class="amount-entry">
                        <span aria-hidden="true">₹</span>
                        <input id="amount" name="amount" type="number" placeholder="0" value="{{ $typedAmount ?: '' }}" inputmode="numeric" min="{{ $minWithdrawal }}" max="{{ min($maxWithdrawal, max($player->balance, $minWithdrawal)) }}" step="1" required autofocus autocomplete="off" data-withdraw-amount @error('amount') aria-invalid="true" aria-describedby="amount-error" @enderror>
                    </div>
                    <p class="amount-limits">You can withdraw up to ₹{{ number_format(min($player->balance, $maxWithdrawal)) }} · Min ₹{{ number_format($minWithdrawal) }}</p>
                    @error('amount')
                        <p class="field-error" id="amount-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="tax-box" aria-live="polite" data-tax-box data-tax-percent="{{ $taxPercent }}">
                    <div><span>Withdraw amount</span><b>₹<span data-tax-amount-out>{{ number_format($typedAmount) }}</span></b></div>
                    <div class="tax"><span>Tax ({{ $taxPercent }}%)</span><b>−₹<span data-tax-out>{{ number_format(WithdrawalRequest::taxFor($typedAmount)) }}</span></b></div>
                    <div class="receive"><span>You will receive</span><b>₹<span data-receive-out>{{ number_format($typedAmount - WithdrawalRequest::taxFor($typedAmount)) }}</span></b></div>
                </div>

                <p class="method-heading" id="methodHeading">Where should we send it?</p>
                <fieldset class="method-choices" aria-labelledby="methodHeading">
                    @foreach ($methodChoices as $methodChoice)
                        <label class="method-choice">
                            <input type="radio" name="method" value="{{ $methodChoice['method']->value }}" required @checked($chosenMethod === $methodChoice['method']) data-method-label="{{ $methodChoice['method']->label() }}">
                            <span class="method-tick" aria-hidden="true">&#10003;</span>
                            <span class="method-icon" aria-hidden="true"><x-auth.icon :name="$methodChoice['icon']" /></span>
                            <b>{{ $methodChoice['method']->label() }}</b>
                            <small>{{ $methodChoice['hint'] }}</small>
                        </label>
                    @endforeach
                </fieldset>
                @error('method')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <button type="submit" class="btn-gold" data-withdraw-next @disabled($player->balance < $minWithdrawal)>
                    <span>Next</span>
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12 H19 M13 6 L19 12 L13 18"/></svg>
                </button>

                @if ($player->balance < $minWithdrawal)
                    <p class="wallet-hint">You need at least ₹{{ $minWithdrawal }} in your balance to withdraw.</p>
                @endif
            </form>

            <div class="step-loader" role="status" aria-live="polite" hidden data-step-loader>
                <div class="step-loader-ring" aria-hidden="true"><span class="step-loader-coin">₹</span></div>
                <p>Loading <span data-step-loader-method></span> details…<small data-step-loader-amount></small></p>
            </div>
        @else
            @php($taxAmount = WithdrawalRequest::taxFor($withdrawAmount))

            <div class="withdraw-summary">
                <div class="withdraw-summary-top">
                    <span>
                        <small>You will receive ({{ $withdrawMethod->label() }})</small>
                        <b>₹{{ number_format($withdrawAmount - $taxAmount) }}</b>
                    </span>
                    <a href="{{ route('wallet.withdrawals.create', ['amount' => $withdrawAmount, 'method' => $withdrawMethod->value]) }}">Change</a>
                </div>
                <span>₹{{ number_format($withdrawAmount) }} withdraw <span class="tax">− ₹{{ number_format($taxAmount) }} tax ({{ $taxPercent }}%)</span></span>
            </div>

            <form method="POST" action="{{ route('wallet.withdrawals.store') }}" enctype="multipart/form-data" class="auth-form withdraw-form" data-withdraw-details-form>
                @csrf
                <input type="hidden" name="amount" value="{{ $withdrawAmount }}">
                <input type="hidden" name="method" value="{{ $withdrawMethod->value }}">
                @error('amount')
                    <p class="field-error">{{ $message }}</p>
                @enderror

                <p class="details-heading">{{ $withdrawMethod === WithdrawalMethod::Upi ? 'Enter your UPI details' : 'Enter your bank details' }}</p>

                <div class="details-fields">
                    @if ($withdrawMethod === WithdrawalMethod::Upi)
                        <x-auth.field icon="at" name="upi_id" placeholder="UPI ID, e.g. yourname@demo" maxlength="60" autocomplete="off" autocapitalize="none" spellcheck="false" required data-review-source="upi_id" />

                        <div class="qr-picker">
                            <div class="qr-picker-head">UPI QR code <small>Optional</small></div>
                            <div class="qr-preview" hidden data-qr-preview>
                                <img alt="Chosen QR code" data-qr-preview-image>
                                <span data-qr-preview-name></span>
                                <button type="button" data-qr-remove>Remove</button>
                            </div>
                            <label class="qr-picker-button" data-qr-pick>
                                <x-auth.icon name="qr" />
                                <span>Choose QR image</span>
                                <input type="file" name="upi_qr" accept="image/png,image/jpeg,image/webp" data-qr-input>
                            </label>
                            <p class="wallet-hint">PNG, JPG or WEBP up to 4 MB. Saved as a demo copy with a DEMO band across it.</p>
                            @error('upi_qr')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @else
                        <x-auth.field icon="user" name="bank_account_name" placeholder="Account holder name" maxlength="60" autocomplete="off" required data-review-source="bank_account_name" />
                        <x-auth.field icon="hash" name="bank_account_number" placeholder="Account number (9–18 digits)" inputmode="numeric" maxlength="18" autocomplete="off" required data-digits-only data-review-source="bank_account_number" />
                        <x-auth.field icon="bank" name="bank_ifsc" placeholder="IFSC code, e.g. DEMO0123456" maxlength="11" autocomplete="off" autocapitalize="characters" spellcheck="false" required data-review-source="bank_ifsc" />
                    @endif
                </div>

                <button type="submit" class="btn-gold" data-withdraw-ok>
                    <x-auth.icon name="bank" />
                    <span>OK</span>
                </button>
            </form>

            <x-wallet-dialog id="withdrawalReview" title="Confirm Withdrawal" :amount="'₹'.number_format($withdrawAmount)" note="Check everything once more. The full amount leaves your balance now and waits for the admin. Demo coins only.">
                <li><span>Tax ({{ $taxPercent }}%)</span><b class="tax">−₹{{ number_format($taxAmount) }}</b></li>
                <li><span>You will receive</span><b class="receive">₹{{ number_format($withdrawAmount - $taxAmount) }}</b></li>
                <li><span>Method</span><b>{{ $withdrawMethod->label() }}</b></li>
                @if ($withdrawMethod === WithdrawalMethod::Upi)
                    <li><span>UPI ID</span><b data-review="upi_id"></b></li>
                    <li hidden data-review-qr-row><span>QR code</span><img alt="Chosen QR code" data-review-qr></li>
                @else
                    <li><span>Account holder</span><b data-review="bank_account_name"></b></li>
                    <li><span>Account number</span><b data-review="bank_account_number"></b></li>
                    <li><span>IFSC</span><b data-review="bank_ifsc"></b></li>
                @endif

                <x-slot:actions>
                    <button type="button" class="wallet-dialog-secondary" data-close-dialog>Edit</button>
                    <button type="button" class="btn-gold" data-confirm-withdrawal><span>Confirm</span></button>
                </x-slot:actions>
            </x-wallet-dialog>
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
                            To {{ $withdrawalRequest->payoutTarget() }}
                            <span class="meta">
                                {{ $withdrawalRequest->created_at->diffForHumans() }}
                                @if ($withdrawalRequest->admin_note) · {{ $withdrawalRequest->admin_note }} @endif
                            </span>
                        </span>
                        <span class="amount" style="color: {{ $statusColors[$withdrawalRequest->status->value] }}">
                            ₹{{ number_format($withdrawalRequest->amount) }}
                            <span class="meta">{{ $withdrawalStatusLabels[$withdrawalRequest->status->value] }} · you get ₹{{ number_format($withdrawalRequest->payout_amount) }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if (session('withdrawalSubmitted'))
        <x-wallet-dialog id="withdrawalSuccess" title="Request Sent!" :amount="'₹'.number_format(session('withdrawalSubmitted.payout_amount'))" note="The admin will review your withdrawal soon. If it is rejected, the full amount comes back to your balance. Demo coins only, nothing is really paid out." success open-on-load>
            <li><span>Withdrawn</span><b>₹{{ number_format(session('withdrawalSubmitted.amount')) }}</b></li>
            <li><span>Tax ({{ $taxPercent }}%)</span><b class="tax">−₹{{ number_format(session('withdrawalSubmitted.tax_amount')) }}</b></li>
            <li><span>You will receive</span><b class="receive">₹{{ number_format(session('withdrawalSubmitted.payout_amount')) }}</b></li>
            <li><span>{{ session('withdrawalSubmitted.method') }}</span><b>{{ session('withdrawalSubmitted.payout_target') }}</b></li>
            <li><span>Status</span><b class="pending">Waiting for approval</b></li>

            <x-slot:actions>
                <button type="button" class="btn-gold" data-close-dialog><span>OK</span></button>
            </x-slot:actions>
        </x-wallet-dialog>
    @endif

    <x-slot:scripts>
        <script>
            (() => {
                const formatRupees = (value) => Number(value).toLocaleString('en-IN');

                /* Step 1: live tax, then a 1 second loader before the details step. */
                const amountForm = document.querySelector('[data-withdraw-amount-form]');

                if (amountForm) {
                    const amountInput = amountForm.querySelector('[data-withdraw-amount]');
                    const taxBox = amountForm.querySelector('[data-tax-box]');
                    const taxPercent = Number(taxBox.dataset.taxPercent);
                    const nextButton = amountForm.querySelector('[data-withdraw-next]');
                    const loader = document.querySelector('[data-step-loader]');
                    const loaderDelayMs = 1000;
                    /* Tracked here: the layout's shared .auth-form script disables the button before this handler runs. */
                    let isGoingToDetails = false;

                    const showTax = () => {
                        const amount = Math.max(0, Math.floor(Number(amountInput.value) || 0));
                        const tax = Math.ceil(amount * taxPercent / 100);

                        taxBox.querySelector('[data-tax-amount-out]').textContent = formatRupees(amount);
                        taxBox.querySelector('[data-tax-out]').textContent = formatRupees(tax);
                        taxBox.querySelector('[data-receive-out]').textContent = formatRupees(amount - tax);
                    };

                    amountInput.addEventListener('input', showTax);
                    showTax();

                    amountForm.addEventListener('submit', (event) => {
                        event.preventDefault();

                        if (isGoingToDetails) {
                            return;
                        }

                        const chosenMethod = amountForm.querySelector('input[name="method"]:checked');
                        isGoingToDetails = true;
                        nextButton.disabled = true;
                        loader.querySelector('[data-step-loader-method]').textContent = chosenMethod.dataset.methodLabel;
                        loader.querySelector('[data-step-loader-amount]').textContent = 'for ₹' + formatRupees(amountInput.value);
                        loader.hidden = false;
                        window.setTimeout(() => amountForm.submit(), loaderDelayMs);
                    });

                    /* Coming back with the browser's back button must not leave the loader on screen. */
                    window.addEventListener('pageshow', () => {
                        loader.hidden = true;
                        isGoingToDetails = false;
                        nextButton.disabled = false;
                    });
                }

                /* Step 2: QR picker, then the confirmation popup before the request is sent. */
                const detailsForm = document.querySelector('[data-withdraw-details-form]');

                if (! detailsForm) {
                    return;
                }

                const okButton = detailsForm.querySelector('[data-withdraw-ok]');
                const reviewDialog = document.getElementById('withdrawalReview');
                const confirmButton = reviewDialog.querySelector('[data-confirm-withdrawal]');
                const qrInput = detailsForm.querySelector('[data-qr-input]');
                const qrPreview = detailsForm.querySelector('[data-qr-preview]');
                const reviewQrRow = reviewDialog.querySelector('[data-review-qr-row]');
                let qrPreviewUrl = null;
                let isConfirmed = false;

                if (qrInput) {
                    const showChosenQr = () => {
                        if (qrPreviewUrl) {
                            URL.revokeObjectURL(qrPreviewUrl);
                            qrPreviewUrl = null;
                        }

                        const chosenFile = qrInput.files[0];
                        qrPreview.hidden = ! chosenFile;
                        detailsForm.querySelector('[data-qr-pick] span').textContent = chosenFile ? 'Choose another image' : 'Choose QR image';

                        if (chosenFile) {
                            qrPreviewUrl = URL.createObjectURL(chosenFile);
                            qrPreview.querySelector('[data-qr-preview-image]').src = qrPreviewUrl;
                            qrPreview.querySelector('[data-qr-preview-name]').textContent = chosenFile.name;
                        }
                    };

                    qrInput.addEventListener('change', showChosenQr);
                    qrPreview.querySelector('[data-qr-remove]').addEventListener('click', () => {
                        qrInput.value = '';
                        showChosenQr();
                    });
                }

                detailsForm.addEventListener('submit', (event) => {
                    if (isConfirmed) {
                        return;
                    }

                    event.preventDefault();
                    okButton.disabled = false;

                    reviewDialog.querySelectorAll('[data-review]').forEach((reviewValue) => {
                        reviewValue.textContent = detailsForm.querySelector(`[data-review-source="${reviewValue.dataset.review}"]`).value.trim();
                    });

                    if (reviewQrRow) {
                        reviewQrRow.hidden = ! qrPreviewUrl;
                        reviewDialog.querySelector('[data-review-qr]').src = qrPreviewUrl ?? '';
                    }

                    reviewDialog.showModal();
                });

                confirmButton.addEventListener('click', () => {
                    isConfirmed = true;
                    confirmButton.disabled = true;
                    detailsForm.requestSubmit();
                });
            })();
        </script>
    </x-slot:scripts>
</x-auth.layout>
