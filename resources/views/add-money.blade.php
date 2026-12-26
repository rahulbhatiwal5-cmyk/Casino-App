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
@endphp

<x-auth.layout title="Add Money" heading="Add Money" subtitle="Balance: ₹{{ number_format($player->balance) }}" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .page-back { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 12px; padding: 5px 12px 5px 8px; border-radius: 999px; border: 1px solid rgba(245, 200, 66, .55); background: rgba(0, 0, 0, .3); color: var(--gold-2); font-size: 13px; font-weight: 600; text-decoration: none; }
            .page-back svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2.6; stroke-linecap: round; stroke-linejoin: round; }
            .page-back:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; }
            .wallet-banner { margin-bottom: 14px; padding: 8px 10px; border-radius: 10px; border: 1px dashed #ffb347; background: rgba(0, 0, 0, .4); color: #ffd9a0; font-size: 12.5px; text-align: center; line-height: 1.4; }
            .wallet-banner b { color: #ffe14d; }

            /* Step indicator */
            .deposit-steps { list-style: none; display: flex; align-items: center; gap: 8px; margin: 0 4px 16px; padding: 0; font-size: 12.5px; font-weight: 600; color: var(--text-soft); }
            .deposit-steps li { display: flex; align-items: center; gap: 6px; opacity: .65; }
            .deposit-steps li.is-active, .deposit-steps li.is-done { opacity: 1; }
            .deposit-steps li.is-active { color: var(--gold-2); }
            .deposit-steps .dot { display: grid; place-items: center; width: 24px; height: 24px; border-radius: 50%; border: 1.5px solid rgba(245, 200, 66, .6); background: rgba(0, 0, 0, .35); font-size: 12px; font-weight: 800; }
            .deposit-steps .is-active .dot { border-color: transparent; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; box-shadow: 0 0 10px rgba(255, 214, 92, .6); }
            .deposit-steps .is-done .dot { border-color: transparent; background: linear-gradient(180deg, #8dff97, #2fa53c); color: #06320c; }
            .deposit-steps .line { flex: 1; height: 2px; border-radius: 2px; background: linear-gradient(90deg, rgba(245, 200, 66, .7), rgba(245, 200, 66, .15)); opacity: 1; }

            /* Step 1: amount */
            .deposit-account { display: flex; align-items: center; gap: 10px; padding: 10px 12px; border-radius: 14px; border: 1px solid rgba(245, 200, 66, .3); background: rgba(0, 0, 0, .3); }
            .deposit-account .avatar { display: grid; place-items: center; flex-shrink: 0; width: 36px; height: 36px; border-radius: 50%; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; font-weight: 800; }
            .deposit-account span { display: grid; min-width: 0; }
            .deposit-account small { font-size: 11.5px; color: var(--text-soft); opacity: .75; }
            .deposit-account b { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 15px; color: #fff; }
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
            .quick-amounts { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; }
            .quick-amount { padding: 8px 0; border-radius: 999px; border: 1.5px solid rgba(245, 200, 66, .55); background: rgba(0, 0, 0, .35); color: var(--gold-2); font: inherit; font-size: 12.5px; font-weight: 800; cursor: pointer; transition: transform .12s, background .12s; }
            .quick-amount:hover { transform: translateY(-1px); }
            .quick-amount[aria-pressed="true"] { border-color: transparent; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; }
            .quick-amount:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; }
            .deposit-form .btn-gold .icon { width: 26px; height: 26px; }

            /* Bonus coupons */
            .coupon-offers { display: grid; gap: 8px; }
            .coupon-offers-title { display: flex; align-items: center; gap: 6px; margin: 0 4px; font-size: 13px; font-weight: 600; letter-spacing: .03em; color: var(--cream); }
            .coupon-offers-title svg { width: 18px; height: 18px; fill: none; stroke: var(--gold-2); stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
            .coupon-card { position: relative; display: flex; align-items: center; gap: 12px; width: 100%; padding: 10px 12px 10px 0; border-radius: 14px; border: 1.5px dashed rgba(245, 200, 66, .55); background: rgba(0, 0, 0, .35); color: var(--text-soft); font: inherit; text-align: left; cursor: pointer; transition: border-color .15s, background .15s, transform .12s; }
            .coupon-card:hover { transform: translateY(-1px); }
            .coupon-card:focus-visible { outline: 2px solid #ffe14d; outline-offset: 2px; }
            .coupon-card[aria-pressed="true"] { border-style: solid; border-color: #7dff8a; background: linear-gradient(90deg, rgba(47, 165, 60, .25), rgba(0, 0, 0, .35)); }
            .coupon-bonus { display: grid; place-items: center; flex-shrink: 0; width: 78px; align-self: stretch; margin: -10px 0; border-right: 1.5px dashed rgba(245, 200, 66, .45); font-family: 'Lilita One', 'Poppins', sans-serif; font-size: 22px; line-height: 1; color: #7dff8a; text-align: center; }
            .coupon-bonus small { display: block; margin-top: 3px; font-family: 'Poppins', sans-serif; font-size: 10px; font-weight: 800; letter-spacing: .12em; color: var(--gold-2); }
            .coupon-info { display: grid; flex: 1; min-width: 0; gap: 2px; }
            .coupon-info b { font-size: 14px; color: #fff; }
            .coupon-info small { font-size: 11.5px; opacity: .8; }
            .coupon-info code { font-family: inherit; font-weight: 800; color: var(--gold-2); letter-spacing: .04em; }
            .coupon-apply { flex-shrink: 0; padding: 5px 10px; border-radius: 999px; border: 1px solid rgba(245, 200, 66, .6); font-size: 12px; font-weight: 800; color: var(--gold-2); }
            .coupon-card[aria-pressed="true"] .coupon-apply { border-color: transparent; background: linear-gradient(180deg, #8dff97, #2fa53c); color: #06320c; }
            .coupon-hint { margin: 0 4px; font-size: 12.5px; line-height: 1.4; color: #7dff8a; }
            .coupon-hint.is-warning { color: #ffd36b; }
            .coupon-hint:empty { display: none; }
            .wagering-note { margin: 0 4px; font-size: 12.5px; line-height: 1.4; text-align: center; color: var(--text-soft); }
            .wagering-note b { color: #ffd36b; font-variant-numeric: tabular-nums; }
            .coupon-offers .field-error { margin: 0 4px; }

            /* 1 second "generating QR" loader between the two steps */
            .qr-loader { position: fixed; z-index: 60; inset: 0; display: grid; place-items: center; align-content: center; gap: 16px; background: rgba(12, 0, 1, .82); backdrop-filter: blur(3px); color: var(--cream); text-align: center; animation: loader-fade .2s ease-out; }
            .qr-loader[hidden] { display: none; }
            .qr-loader-ring { position: relative; width: 84px; height: 84px; border-radius: 50%; border: 5px solid rgba(245, 200, 66, .18); border-top-color: #ffd65c; border-right-color: #e39a14; animation: loader-spin .8s linear infinite; }
            .qr-loader-coin { position: absolute; inset: 12px; display: grid; place-items: center; border-radius: 50%; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; font-family: 'Lilita One', 'Poppins', sans-serif; font-size: 26px; animation: loader-spin .8s linear infinite reverse; }
            .qr-loader p { font-size: 16px; font-weight: 600; }
            .qr-loader small { display: block; margin-top: 2px; font-size: 13px; font-weight: 500; color: var(--text-soft); opacity: .8; }
            @keyframes loader-spin { to { transform: rotate(360deg); } }
            @keyframes loader-fade { from { opacity: 0; } }

            /* Step 2: QR and UTR */
            .deposit-summary { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; padding: 10px 14px; border-radius: 14px; border: 1.5px solid rgba(245, 200, 66, .6); background: linear-gradient(180deg, rgba(122, 26, 20, .6), rgba(0, 0, 0, .35)); }
            .deposit-summary span { display: grid; min-width: 0; }
            .deposit-summary small { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 12px; color: var(--text-soft); }
            .deposit-summary b { font-size: 24px; line-height: 1.15; color: var(--gold-2); font-variant-numeric: tabular-nums; }
            .deposit-summary .bonus { display: block; margin-top: 2px; font-size: 12.5px; font-weight: 600; color: #7dff8a; }
            .deposit-summary .wagering { display: block; margin-top: 2px; font-size: 12.5px; color: #ffd36b; }
            .deposit-summary a { flex-shrink: 0; padding: 5px 12px; border-radius: 999px; border: 1px solid rgba(245, 200, 66, .6); color: var(--gold-2); font-size: 12.5px; font-weight: 600; text-decoration: none; }
            .qr-section { display: grid; justify-items: center; gap: 10px; margin-bottom: 18px; padding: 16px 14px; border-radius: 18px; border: 1px solid rgba(245, 200, 66, .35); background: rgba(0, 0, 0, .3); animation: qr-reveal .45s cubic-bezier(.2, 1.2, .4, 1); }
            .qr-section h3 { font-size: 16px; color: var(--cream); }
            .qr-frame { position: relative; padding: 10px; }
            .qr-frame::before, .qr-frame::after { content: ""; position: absolute; inset: 0; border: 3px solid var(--gold-2); border-radius: 16px; pointer-events: none; }
            .qr-frame::before { clip-path: polygon(0 0, 28% 0, 28% 4px, 4px 4px, 4px 28%, 0 28%, 0 72%, 4px 72%, 4px calc(100% - 4px), 28% calc(100% - 4px), 28% 100%, 0 100%); }
            .qr-frame::after { clip-path: polygon(72% 0, 100% 0, 100% 28%, calc(100% - 4px) 28%, calc(100% - 4px) 4px, 72% 4px, 72% calc(100% - 4px), calc(100% - 4px) calc(100% - 4px), calc(100% - 4px) 72%, 100% 72%, 100% 100%, 72% 100%); }
            .qr-frame svg, .qr-frame .qr-demo-image { display: block; width: 180px; height: 180px; border-radius: 10px; background: #fff; }
            .qr-frame svg { padding: 10px; }
            .qr-scan { position: absolute; left: 14px; right: 14px; top: 14px; height: 3px; border-radius: 3px; background: linear-gradient(90deg, transparent, #ff3b3b, transparent); box-shadow: 0 0 10px #ff3b3b; animation: qr-scan 2.2s ease-in-out infinite alternate; pointer-events: none; }
            .qr-section .upi { font-size: 13px; color: var(--text-soft); text-align: center; }
            .qr-section .upi b { color: var(--gold-2); }
            @keyframes qr-reveal { from { opacity: 0; transform: scale(.9); } }
            @keyframes qr-scan { to { top: calc(100% - 17px); } }
            .deposit-label { display: block; margin: 0 4px 6px; font-size: 12.5px; font-weight: 600; letter-spacing: .03em; color: var(--cream); }
            .deposit-hint { margin: 5px 4px 0; font-size: 11.5px; color: var(--text-soft); opacity: .8; }

            @media (prefers-reduced-motion: reduce) {
                .qr-loader, .qr-section, .qr-scan { animation: none; }
                .qr-scan { display: none; }
                .qr-loader-ring, .qr-loader-coin { animation-duration: 2.4s; }
            }
        </style>
    </x-slot:styles>

    <a class="page-back" href="{{ route('wallet') }}">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5 L8 12 L15 19"/></svg>
        Wallet
    </a>

    {{-- <p class="wallet-banner" role="note">
        <b>Educational demo.</b> No real money. Don't pay anyone: the QR picture is a fake that can't be scanned, just enter any 12 digit
        number as the UTR.
    </p> --}}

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
        <form method="GET" action="{{ route('wallet.deposits.create') }}" class="auth-form deposit-form" data-deposit-amount-form>
            <input type="hidden" name="step" value="pay">

            <div class="deposit-account">
                <span class="avatar" aria-hidden="true">{{ Str::upper(Str::substr($player->name, 0, 1)) }}</span>
                <span>
                    <small>Adding to</small>
                    <b>{{ $player->name }}</b>
                </span>
            </div>

            <div @class(['amount-pad', 'has-error' => $errors->has('amount')])>
                <label for="amount">Enter amount</label>
                <div class="amount-entry">
                    <span aria-hidden="true">₹</span>
                    <input id="amount" name="amount" type="number" placeholder="0" value="{{ old('amount', $depositAmount) }}" inputmode="numeric" min="{{ $minDeposit }}" max="{{ $maxDeposit }}" step="1" required autofocus autocomplete="off" data-deposit-amount @error('amount') aria-invalid="true" aria-describedby="amount-error" @enderror>
                </div>
                <p class="amount-limits">Min ₹{{ number_format($minDeposit) }} · Max ₹{{ number_format($maxDeposit) }}</p>
                @error('amount')
                    <p class="field-error" id="amount-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="quick-amounts" role="group" aria-label="Quick amounts">
                @foreach ($quickDepositAmounts as $quickAmount)
                    <button type="button" class="quick-amount" data-quick-amount="{{ $quickAmount }}" aria-pressed="false">₹{{ number_format($quickAmount) }}</button>
                @endforeach
            </div>

            @if ($coupons->isNotEmpty())
                <section class="coupon-offers" aria-labelledby="couponOffersTitle">
                    <h3 class="coupon-offers-title" id="couponOffersTitle">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="8" width="18" height="13" rx="2"/><path d="M12 8 V21 M3 12 H21 M12 8 C10 4 6 4 7 7 C7.5 8 12 8 12 8 Z M12 8 C14 4 18 4 17 7 C16.5 8 12 8 12 8 Z"/></svg>
                        Bonus coupons · tap one to apply
                    </h3>

                    <input type="hidden" name="coupon" value="{{ old('coupon', $chosenCouponCode) }}" data-coupon-input>

                    @foreach ($coupons as $coupon)
                        <button type="button" class="coupon-card" aria-pressed="false" data-coupon-code="{{ $coupon->code }}" data-coupon-min="{{ $coupon->min_amount }}" data-coupon-bonus="{{ $coupon->bonus_amount }}">
                            <span class="coupon-bonus" aria-hidden="true">+₹{{ number_format($coupon->bonus_amount) }}<small>BONUS</small></span>
                            <span class="coupon-info">
                                <b>Add ₹{{ number_format($coupon->min_amount) }} or more</b>
                                <small>Get ₹{{ number_format($coupon->bonus_amount) }} extra · Code <code>{{ $coupon->code }}</code></small>
                            </span>
                            <span class="coupon-apply" data-coupon-apply-label>Apply</span>
                        </button>
                    @endforeach

                    <p class="coupon-hint" role="status" aria-live="polite" data-coupon-hint></p>
                    @error('coupon')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </section>
            @endif

            @if ($wageringPercent > 0)
                <p class="wagering-note" data-wagering-percent="{{ $wageringPercent }}">
                    Wagering {{ $wageringPercent }}%: bet <b data-wagering-amount>{{ $wageringPercent }}% of money added</b> to unlock withdraw.
                </p>
            @endif

            <button type="submit" class="btn-gold" data-deposit-next>
                <span>Next</span>
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12 H19 M13 6 L19 12 L13 18"/></svg>
            </button>
        </form>

        <div class="qr-loader" role="status" aria-live="polite" hidden data-qr-loader>
            <div class="qr-loader-ring" aria-hidden="true"><span class="qr-loader-coin">₹</span></div>
            <p>Generating QR code…<small data-qr-loader-amount></small></p>
        </div>
    @else
        <div class="deposit-summary">
            <span>
                <small>Adding to {{ $player->name }}</small>
                <b>₹{{ number_format($depositAmount) }}</b>
                @if ($chosenCoupon)
                    <span class="bonus">+₹{{ number_format($chosenCoupon->bonus_amount) }} bonus ({{ $chosenCoupon->code }}) · You get ₹{{ number_format($depositAmount + $chosenCoupon->bonus_amount) }}</span>
                @endif
                @if ($wageringAmount > 0)
                    <span class="wagering">Bet ₹{{ number_format($wageringAmount) }} ({{ $wageringPercent }}%) to unlock withdraw</span>
                @endif
            </span>
            <a href="{{ route('wallet.deposits.create', array_filter(['amount' => $depositAmount, 'coupon' => $chosenCoupon?->code])) }}">Change</a>
        </div>

        <section class="qr-section" aria-labelledby="qrHeading">
            <h3 id="qrHeading">Scan &amp; pay ₹{{ number_format($depositAmount) }}</h3>
            <div class="qr-frame">
                @if ($depositQrUrl)
                    <img class="qr-demo-image" src="{{ $depositQrUrl }}" width="240" height="240" alt="Demo QR picture with a DEMO band across it">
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
                <span class="qr-scan" aria-hidden="true"></span>
            </div>
            {{-- <p class="upi">UPI ID: <b>demo@upi</b> (not real)</p> --}}
        </section>

        <form method="POST" action="{{ route('wallet.deposits.store') }}" class="auth-form">
            @csrf
            <input type="hidden" name="amount" value="{{ $depositAmount }}">
            @if ($chosenCoupon)
                <input type="hidden" name="coupon" value="{{ $chosenCoupon->code }}">
            @endif
            @error('amount')
                <p class="field-error">{{ $message }}</p>
            @enderror
            @error('coupon')
                <p class="field-error">{{ $message }}</p>
            @enderror

            <div>
                <span class="deposit-label">UTR / reference number</span>
                <x-auth.field icon="hash" name="utr" placeholder="12 digit UTR number" inputmode="numeric" maxlength="14" autocomplete="off" required />
                <p class="deposit-hint">Payment: type any 12 digit number.</p>
            </div>

            <button type="submit" class="btn-gold">
                <x-auth.icon name="rupee" />
                <span>Submit request</span>
            </button>
        </form>
    @endif

    <x-slot:scripts>
        <script>
            (() => {
                const amountForm = document.querySelector('[data-deposit-amount-form]');

                if (! amountForm) {
                    return;
                }

                const amountInput = amountForm.querySelector('[data-deposit-amount]');
                const nextButton = amountForm.querySelector('[data-deposit-next]');
                const quickAmountButtons = amountForm.querySelectorAll('[data-quick-amount]');
                const loader = document.querySelector('[data-qr-loader]');
                const loaderAmount = loader.querySelector('[data-qr-loader-amount]');
                const loaderDelayMs = 1000;
                /*
                 * Tracked here, not with nextButton.disabled: the layout's shared .auth-form script disables
                 * the submit button before this handler runs, so the button state can't say "already sent".
                 */
                let isGoingToPayStep = false;

                const markQuickAmount = () => {
                    quickAmountButtons.forEach((button) => {
                        button.setAttribute('aria-pressed', String(button.dataset.quickAmount === amountInput.value));
                    });
                };

                quickAmountButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        amountInput.value = button.dataset.quickAmount;
                        markQuickAmount();
                        amountInput.focus();
                    });
                });

                amountInput.addEventListener('input', markQuickAmount);
                markQuickAmount();

                /* Bonus coupons: tap to apply (raising the amount to the coupon's minimum), tap again to remove. */
                const couponInput = amountForm.querySelector('[data-coupon-input]');
                const couponCards = amountForm.querySelectorAll('[data-coupon-code]');
                const couponHint = amountForm.querySelector('[data-coupon-hint]');
                const rupees = (value) => '₹' + Number(value).toLocaleString('en-IN');
                const chosenCouponCard = () => [...couponCards].find((card) => card.dataset.couponCode === couponInput?.value);

                const showCoupons = () => {
                    if (! couponInput) {
                        return;
                    }

                    const chosenCard = chosenCouponCard();
                    const amount = Number(amountInput.value) || 0;

                    /* A coupon the admin switched off since has no card any more: drop it. */
                    if (! chosenCard) {
                        couponInput.value = '';
                    }

                    couponCards.forEach((card) => {
                        const isChosen = card === chosenCard;
                        card.setAttribute('aria-pressed', String(isChosen));
                        card.querySelector('[data-coupon-apply-label]').textContent = isChosen ? 'Applied ✓' : 'Apply';
                    });

                    couponHint.classList.remove('is-warning');

                    if (! chosenCard) {
                        couponHint.textContent = '';

                        return;
                    }

                    const minAmount = Number(chosenCard.dataset.couponMin);
                    const bonus = Number(chosenCard.dataset.couponBonus);

                    if (amount < minAmount) {
                        couponHint.classList.add('is-warning');
                        couponHint.textContent = 'Add ' + rupees(minAmount - amount) + ' more to get the ' + rupees(bonus) + ' bonus.';
                    } else {
                        couponHint.textContent = 'You will get ' + rupees(amount) + ' + ' + rupees(bonus) + ' bonus = ' + rupees(amount + bonus) + ' in your wallet.';
                    }
                };

                /* The bet needed before withdrawing, counted on the amount plus the coupon bonus it qualifies for. */
                const wageringNote = amountForm.querySelector('[data-wagering-percent]');

                const showWagering = () => {
                    if (! wageringNote) {
                        return;
                    }

                    const percent = Number(wageringNote.dataset.wageringPercent);
                    const amount = Math.max(0, Number(amountInput.value) || 0);
                    const chosenCard = chosenCouponCard();
                    const bonus = chosenCard && amount >= Number(chosenCard.dataset.couponMin) ? Number(chosenCard.dataset.couponBonus) : 0;

                    wageringNote.querySelector('[data-wagering-amount]').textContent = amount > 0
                        ? rupees(Math.ceil((amount + bonus) * percent / 100))
                        : percent + '% of money added';
                };

                couponCards.forEach((card) => {
                    card.addEventListener('click', () => {
                        if (couponInput.value === card.dataset.couponCode) {
                            couponInput.value = '';
                        } else {
                            couponInput.value = card.dataset.couponCode;

                            if ((Number(amountInput.value) || 0) < Number(card.dataset.couponMin)) {
                                amountInput.value = card.dataset.couponMin;
                                markQuickAmount();
                            }
                        }

                        showCoupons();
                        showWagering();
                    });
                });

                amountInput.addEventListener('input', () => {
                    showCoupons();
                    showWagering();
                });
                quickAmountButtons.forEach((button) => button.addEventListener('click', () => {
                    showCoupons();
                    showWagering();
                }));
                showCoupons();
                showWagering();

                /* Show the loader for a second, then open the QR step. */
                amountForm.addEventListener('submit', (event) => {
                    event.preventDefault();

                    if (isGoingToPayStep) {
                        return;
                    }

                    const submittedCoupon = chosenCouponCard();

                    if (submittedCoupon && (Number(amountInput.value) || 0) < Number(submittedCoupon.dataset.couponMin)) {
                        nextButton.disabled = false;
                        showCoupons();
                        couponHint.scrollIntoView({ block: 'center', behavior: 'smooth' });

                        return;
                    }

                    isGoingToPayStep = true;
                    nextButton.disabled = true;
                    loaderAmount.textContent = 'for ' + rupees(amountInput.value)
                        + (submittedCoupon ? ' + ' + rupees(submittedCoupon.dataset.couponBonus) + ' bonus' : '');
                    loader.hidden = false;
                    window.setTimeout(() => amountForm.submit(), loaderDelayMs);
                });

                /* Coming back with the browser's back button must not leave the loader on screen. */
                window.addEventListener('pageshow', () => {
                    loader.hidden = true;
                    isGoingToPayStep = false;
                    nextButton.disabled = false;
                });
            })();
        </script>
    </x-slot:scripts>
</x-auth.layout>
