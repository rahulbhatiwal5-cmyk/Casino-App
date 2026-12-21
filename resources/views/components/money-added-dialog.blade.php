@props([
    'reloadOnClose' => false,
])

{{--
    "Money Added!" popup. While the player has an add money request waiting, the page asks the server
    every few seconds whether the admin approved it, then shows the amount, the coupon bonus (if any)
    and the new balance. With reload-on-close the page reloads after OK, so its balance is fresh.
--}}

@php
    $player = auth()->user();
@endphp

@if ($player && ! $player->is_bot)
    <style>
        .money-added { width: min(340px, calc(100% - 32px)); margin: auto; padding: 0; border: 0; background: transparent; color: #fff; overflow: visible; font-family: 'Poppins', system-ui, sans-serif; }
        .money-added::backdrop { background: rgba(10, 0, 0, .78); }
        .money-added-card { position: relative; padding: 50px 20px 20px; border-radius: 22px; border: 2px solid #f8c740; background: radial-gradient(ellipse 80% 55% at 50% 0%, #1f6b2a 0%, transparent 70%), linear-gradient(180deg, #4a0a0b 0%, #2b0506 60%, #1a0203 100%); box-shadow: 0 20px 60px rgba(0, 0, 0, .6), inset 0 0 0 3px #3a0608, inset 0 0 0 4px rgba(245, 200, 66, .3); text-align: center; animation: money-added-pop .45s cubic-bezier(.2, 1.4, .4, 1); }
        .money-added-icon { position: absolute; top: -40px; left: 50%; display: grid; place-items: center; width: 80px; height: 80px; margin-left: -40px; border-radius: 50%; background: linear-gradient(180deg, #8dff97, #2fa53c); box-shadow: 0 0 0 5px #2b0506, 0 0 0 7px #f8c740, 0 0 26px rgba(125, 255, 138, .6); }
        .money-added-icon svg { width: 44px; height: 44px; fill: none; stroke: #fff; stroke-width: 5; stroke-linecap: round; stroke-linejoin: round; }
        .money-added h2 { margin: 0; font-family: 'Lilita One', 'Poppins', sans-serif; font-weight: 400; font-size: 28px; color: #ffd65c; }
        .money-added-total { margin: 2px 0 0; font-size: 38px; font-weight: 800; line-height: 1.15; color: #7dff8a; font-variant-numeric: tabular-nums; text-shadow: 0 0 14px rgba(125, 255, 138, .45); }
        .money-added-lead { margin: 0 0 14px; font-size: 13px; color: #f6e2b3; }
        .money-added-rows { list-style: none; display: grid; gap: 6px; margin: 0 0 14px; padding: 0; text-align: left; }
        .money-added-rows li { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 9px 12px; border-radius: 10px; background: rgba(0, 0, 0, .35); font-size: 13px; color: #fbeed6; }
        .money-added-rows li[hidden] { display: none; }
        .money-added-rows b { color: #fff; font-size: 14px; font-variant-numeric: tabular-nums; }
        .money-added-rows .is-bonus { border: 1px dashed rgba(125, 255, 138, .6); background: rgba(47, 165, 60, .18); }
        .money-added-rows .is-bonus b { color: #7dff8a; }
        .money-added-rows small { display: block; font-size: 11px; opacity: .75; }
        .money-added-ok { display: block; width: 100%; height: 50px; border: 0; border-radius: 16px; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; font: inherit; font-size: 20px; font-weight: 800; cursor: pointer; box-shadow: 0 4px 0 #8a5208; }
        .money-added-ok:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
        .money-added-note { margin: 10px 0 0; font-size: 11px; color: #ffd9a0; opacity: .8; }
        @keyframes money-added-pop { from { transform: scale(.6); opacity: 0; } }
        @media (prefers-reduced-motion: reduce) { .money-added-card { animation: none; } }
    </style>

    <dialog class="money-added" id="moneyAddedDialog" aria-labelledby="moneyAddedTitle" aria-describedby="moneyAddedLead"
        data-money-added
        data-notice-url="{{ route('wallet.deposits.credited-notice') }}"
        data-csrf-token="{{ csrf_token() }}"
        @if ($player->isAwaitingDepositNews()) data-check-now @endif
        @if ($reloadOnClose) data-reload-on-close @endif>
        <div class="money-added-card">
            <span class="money-added-icon" aria-hidden="true"><svg viewBox="0 0 52 52"><path d="M14 27 L23 36 L39 18"/></svg></span>

            <h2 id="moneyAddedTitle">Money Added!</h2>
            <p class="money-added-total" data-money-total>₹0</p>
            <p class="money-added-lead" id="moneyAddedLead">The admin approved your request. It is in your wallet now.</p>

            <ul class="money-added-rows">
                <li><span>Money you added</span><b data-money-amount>₹0</b></li>
                <li class="is-bonus" data-money-bonus-row hidden>
                    <span>Coupon bonus<small data-money-coupon></small></span>
                    <b data-money-bonus>+₹0</b>
                </li>
                <li><span>Wallet balance now</span><b data-money-balance>₹0</b></li>
            </ul>

            <button type="button" class="money-added-ok" data-money-added-ok>OK, let's play!</button>
            <p class="money-added-note">Demo coins only. No real money.</p>
        </div>
    </dialog>

    <script>
        (() => {
            const dialog = document.querySelector('[data-money-added]');
            const CHECK_EVERY_MS = 5000;
            const rupees = (value) => '₹' + Number(value).toLocaleString('en-IN');
            let isFirstCheck = true;
            let shouldReload = false;

            const show = (notice) => {
                const hasBonus = notice.bonus_amount > 0;

                dialog.querySelector('[data-money-total]').textContent = rupees(notice.total);
                dialog.querySelector('[data-money-amount]').textContent = rupees(notice.amount);
                dialog.querySelector('[data-money-bonus-row]').hidden = ! hasBonus;
                dialog.querySelector('[data-money-bonus]').textContent = '+' + rupees(notice.bonus_amount);
                dialog.querySelector('[data-money-coupon]').textContent = hasBonus && notice.coupon_code ? 'Code ' + notice.coupon_code : '';
                dialog.querySelector('[data-money-balance]').textContent = rupees(notice.balance);
                dialog.showModal();
            };

            const check = async () => {
                const wasFirstCheck = isFirstCheck;
                isFirstCheck = false;
                let keepChecking = true;

                try {
                    const response = await fetch(dialog.dataset.noticeUrl, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': dialog.dataset.csrfToken },
                        cache: 'no-store',
                    });

                    if (response.ok) {
                        const result = await response.json();
                        keepChecking = result.keep_checking;

                        if (result.notice) {
                            /* A page opened before the approval shows an old balance: reload it after OK. */
                            shouldReload = ! wasFirstCheck && 'reloadOnClose' in dialog.dataset;
                            show(result.notice);

                            return;
                        }
                    }
                } catch (error) {
                    /* Offline for a moment: try again on the next tick. */
                }

                if (keepChecking) {
                    window.setTimeout(check, CHECK_EVERY_MS);
                }
            };

            dialog.querySelector('[data-money-added-ok]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) {
                    dialog.close();
                }
            });

            /* After one popup, look again: another request may have been approved too. */
            dialog.addEventListener('close', () => {
                if (shouldReload) {
                    window.location.reload();

                    return;
                }

                window.setTimeout(check, 600);
            });

            if ('checkNow' in dialog.dataset) {
                check();
            }
        })();
    </script>
@endif
