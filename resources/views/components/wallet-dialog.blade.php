@props([
    'id',
    'title',
    'amount' => null,
    'note' => null,
    'success' => false,
    'openOnLoad' => false,
])

{{--
    A gold-framed wallet popup: a list of details, an optional note and the action buttons.
    Buttons with [data-close-dialog] close it; with open-on-load it opens as soon as the page loads.
--}}

@once
    <style>
        .wallet-dialog { width: min(360px, calc(100% - 32px)); margin: auto; padding: 0; border: 0; background: transparent; color: #fff; overflow: visible; }
        .wallet-dialog::backdrop { background: rgba(10, 0, 0, .75); }
        .wallet-dialog-card { position: relative; padding: 22px 20px 20px; border-radius: 22px; border: 2px solid var(--gold-2); background: radial-gradient(ellipse 80% 55% at 50% 0%, #7a1a14 0%, transparent 70%), linear-gradient(180deg, #4a0a0b 0%, #2b0506 60%, #1a0203 100%); box-shadow: 0 20px 60px rgba(0, 0, 0, .6), inset 0 0 0 3px #3a0608, inset 0 0 0 4px rgba(245, 200, 66, .3); text-align: center; animation: wallet-dialog-pop .45s cubic-bezier(.2, 1.4, .4, 1); }
        .wallet-dialog-card.is-success { padding-top: 26px; }
        .wallet-dialog-check { display: block; width: 78px; height: 78px; margin: -64px auto 8px; border-radius: 50%; background: linear-gradient(180deg, #8dff97, #2fa53c); box-shadow: 0 0 0 5px #2b0506, 0 0 0 7px var(--gold-2), 0 0 26px rgba(125, 255, 138, .6); }
        .wallet-dialog-check path { fill: none; stroke: #fff; stroke-width: 5; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 40; stroke-dashoffset: 40; animation: wallet-dialog-draw .45s .3s ease-out forwards; }
        .wallet-dialog-card h2 { font-family: 'Lilita One', 'Poppins', sans-serif; font-weight: 400; font-size: 28px; background: linear-gradient(180deg, #fff3a6 10%, #f5c842 50%, #c9860f 90%); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .wallet-dialog-amount { margin: 2px 0 12px; font-size: 34px; font-weight: 800; color: #7dff8a; font-variant-numeric: tabular-nums; text-shadow: 0 0 14px rgba(125, 255, 138, .45); }
        .wallet-dialog-details { list-style: none; display: grid; gap: 6px; margin: 0 0 14px; padding: 0; text-align: left; }
        .wallet-dialog-details li { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 8px 12px; border-radius: 10px; background: rgba(0, 0, 0, .35); font-size: 13px; color: var(--text-soft); }
        .wallet-dialog-details li[hidden] { display: none; }
        .wallet-dialog-details b { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--cream); font-variant-numeric: tabular-nums; }
        .wallet-dialog-details .pending { color: #ffd36b; }
        .wallet-dialog-details .tax { color: #ff8a8a; }
        .wallet-dialog-details .receive { color: #7dff8a; font-size: 15px; }
        .wallet-dialog-details img { width: 56px; height: 56px; border-radius: 8px; object-fit: cover; background: #fff; }
        .wallet-dialog-note { margin-bottom: 14px; font-size: 12px; line-height: 1.45; color: #ffd9a0; }
        .wallet-dialog-actions { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 10px; }
        .wallet-dialog .btn-gold { margin-top: 0; height: 52px; font-size: 22px; }
        .wallet-dialog-secondary { border: 1.5px solid rgba(245, 200, 66, .6); border-radius: 16px; background: rgba(0, 0, 0, .35); color: var(--gold-2); font: inherit; font-size: 16px; font-weight: 800; cursor: pointer; }
        .wallet-dialog-secondary:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
        .wallet-dialog-spark { position: absolute; top: 0; left: 50%; width: 8px; height: 8px; border-radius: 2px; background: var(--spark-color); opacity: 0; animation: wallet-dialog-spark 1s .35s ease-out forwards; }
        @keyframes wallet-dialog-pop { from { transform: scale(.6); opacity: 0; } }
        @keyframes wallet-dialog-draw { to { stroke-dashoffset: 0; } }
        @keyframes wallet-dialog-spark { 0% { opacity: 1; transform: translate(-50%, 0) rotate(var(--spark-angle)) translateY(0); } 100% { opacity: 0; transform: translate(-50%, 0) rotate(var(--spark-angle)) translateY(-90px); } }

        @media (prefers-reduced-motion: reduce) {
            .wallet-dialog-card, .wallet-dialog-spark { animation: none; }
            .wallet-dialog-check path { animation: none; stroke-dashoffset: 0; }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.wallet-dialog').forEach((dialog) => {
                dialog.querySelectorAll('[data-close-dialog]').forEach((button) => button.addEventListener('click', () => dialog.close()));
                dialog.addEventListener('click', (event) => {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });

                if (dialog.hasAttribute('data-open-on-load')) {
                    dialog.showModal();
                }
            });
        });
    </script>
@endonce

<dialog class="wallet-dialog" id="{{ $id }}" aria-labelledby="{{ $id }}Title" @if ($note) aria-describedby="{{ $id }}Note" @endif @if ($openOnLoad) data-open-on-load @endif>
    <div @class(['wallet-dialog-card', 'is-success' => $success])>
        @if ($success)
            <svg class="wallet-dialog-check" viewBox="0 0 52 52" aria-hidden="true"><path d="M14 27 L23 36 L39 18"/></svg>
            @foreach (range(0, 11) as $sparkIndex)
                <span class="wallet-dialog-spark" aria-hidden="true" style="--spark-color: {{ ['#ffe14d', '#7dff8a', '#ff5a5f', '#5ab0ff'][$sparkIndex % 4] }}; --spark-angle: {{ $sparkIndex * 30 }}deg"></span>
            @endforeach
        @endif

        <h2 id="{{ $id }}Title">{{ $title }}</h2>
        @if ($amount !== null)
            <p class="wallet-dialog-amount">{{ $amount }}</p>
        @endif

        <ul class="wallet-dialog-details">
            {{ $slot }}
        </ul>

        @if ($note)
            <p class="wallet-dialog-note" id="{{ $id }}Note">{{ $note }}</p>
        @endif

        <div class="wallet-dialog-actions">
            {{ $actions }}
        </div>
    </div>
</dialog>
