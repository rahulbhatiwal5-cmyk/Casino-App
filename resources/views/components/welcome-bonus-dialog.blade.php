{{--
    "Welcome bonus" popup. RegistrationOtpController flashes the coins a new player just got, so this
    shows once, on the first game page after signing up. Nothing is shown when the bonus is off.
--}}

@php
    $welcomeBonus = (int) session('welcome_bonus');
@endphp

@if (auth()->check() && $welcomeBonus > 0)
    <style>
        .welcome-bonus { width: min(340px, calc(100% - 32px)); margin: auto; padding: 0; border: 0; background: transparent; color: #fff; overflow: visible; font-family: 'Poppins', system-ui, sans-serif; }
        .welcome-bonus::backdrop { background: rgba(10, 0, 0, .78); }
        .welcome-bonus-card { position: relative; padding: 54px 20px 20px; border-radius: 22px; border: 2px solid #f8c740; background: radial-gradient(ellipse 85% 55% at 50% 0%, #a8361a 0%, transparent 70%), linear-gradient(180deg, #4a0a0b 0%, #2b0506 60%, #1a0203 100%); box-shadow: 0 20px 60px rgba(0, 0, 0, .6), inset 0 0 0 3px #3a0608, inset 0 0 0 4px rgba(245, 200, 66, .3); text-align: center; animation: welcome-bonus-pop .45s cubic-bezier(.2, 1.4, .4, 1); }
        .welcome-bonus-icon { position: absolute; top: -42px; left: 50%; display: grid; place-items: center; width: 84px; height: 84px; margin-left: -42px; border-radius: 50%; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); box-shadow: 0 0 0 5px #2b0506, 0 0 0 7px #f8c740, 0 0 28px rgba(255, 214, 92, .65); }
        .welcome-bonus-icon svg { width: 48px; height: 48px; fill: none; stroke: #7a1a14; stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; animation: welcome-bonus-gift 1.8s ease-in-out infinite; }
        .welcome-bonus h2 { margin: 0; font-family: 'Lilita One', 'Poppins', sans-serif; font-weight: 400; font-size: 28px; line-height: 1.15; color: #ffd65c; overflow-wrap: anywhere; }
        .welcome-bonus-lead { margin: 8px 0 0; font-size: 14px; color: #f6e2b3; }
        .welcome-bonus-amount { margin: 2px 0 0; font-size: 50px; font-weight: 800; line-height: 1.15; color: #7dff8a; font-variant-numeric: tabular-nums; text-shadow: 0 0 16px rgba(125, 255, 138, .45); }
        .welcome-bonus-info { margin: 2px 0 18px; font-size: 13px; color: #fbeed6; }
        .welcome-bonus-ok { display: block; width: 100%; height: 50px; border: 0; border-radius: 16px; background: linear-gradient(180deg, #fff2b0, #ffd65c 45%, #e39a14); color: #3a1600; font: inherit; font-size: 20px; font-weight: 800; cursor: pointer; box-shadow: 0 4px 0 #8a5208; }
        .welcome-bonus-ok:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
        .welcome-bonus-note { margin: 12px 0 0; font-size: 11px; color: #ffd9a0; opacity: .8; }
        @keyframes welcome-bonus-pop { from { transform: scale(.6); opacity: 0; } }
        @keyframes welcome-bonus-gift { 50% { transform: translateY(-3px) rotate(-5deg); } }
        @media (prefers-reduced-motion: reduce) { .welcome-bonus-card, .welcome-bonus-icon svg { animation: none; } }
    </style>

    <dialog class="welcome-bonus" aria-labelledby="welcomeBonusTitle" aria-describedby="welcomeBonusText" data-welcome-bonus>
        <div class="welcome-bonus-card">
            <span class="welcome-bonus-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8.5h14V12M12 8v12.5M12 8C10.5 4 7 4 7 6s2.5 2 5 2Zm0 0c1.5-4 5-4 5-2s-2.5 2-5 2Z"/></svg></span>

            <h2 id="welcomeBonusTitle">Welcome, {{ auth()->user()->name }}!</h2>
            <div id="welcomeBonusText">
                <p class="welcome-bonus-lead">You got a welcome bonus of</p>
                <p class="welcome-bonus-amount">₹{{ number_format($welcomeBonus) }}</p>
                <p class="welcome-bonus-info">It is already in your wallet.</p>
            </div>

            <button type="button" class="welcome-bonus-ok" data-welcome-bonus-ok>OK, let's play!</button>
            <p class="welcome-bonus-note">Demo coins only. No real money.</p>
        </div>
    </dialog>

    <script>
        (() => {
            const dialog = document.querySelector('[data-welcome-bonus]');

            dialog.querySelector('[data-welcome-bonus-ok]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
            dialog.showModal();
        })();
    </script>
@endif
