<x-auth.layout title="Earn Money" heading="Earn Money" subtitle="Coming soon" :with-bottom-nav="true">
    <x-slot:styles>
        <style>
            .earn-soon { display: grid; justify-items: center; gap: 10px; padding: 18px 12px; border-radius: 14px; border: 1px dashed rgba(245, 200, 66, .55); background: rgba(0, 0, 0, .3); text-align: center; }
            .earn-soon svg { width: 54px; height: 54px; fill: none; stroke: var(--gold-2); stroke-width: 1.6; stroke-linecap: round; stroke-linejoin: round; }
            .earn-soon h3 { font-size: 17px; color: var(--cream); }
            .earn-soon p { font-size: 13.5px; line-height: 1.5; color: var(--text-soft); }
            .earn-note { margin-top: 14px; font-size: 12px; line-height: 1.45; text-align: center; color: #ffd9a0; }
            .earn-note b { color: #ffe14d; }
        </style>
    </x-slot:styles>

    <div class="earn-soon">
        <svg viewBox="0 0 24 24" aria-hidden="true">
            <ellipse cx="12" cy="6.5" rx="7" ry="3"/>
            <path d="M5 6.5 V11.5 C5 13.2 8.1 14.5 12 14.5 C15.9 14.5 19 13.2 19 11.5 V6.5"/>
            <path d="M5 11.5 V16.5 C5 18.2 8.1 19.5 12 19.5 C15.9 19.5 19 18.2 19 16.5 V11.5"/>
        </svg>
        <h3>New ways to collect coins are on the way</h3>
        <p>Daily rewards and invite bonuses will show up here. Check back soon!</p>
    </div>

    <p class="earn-note" role="note">
        <b>Educational demo project.</b> Everything here uses demo coins: there is no real money to earn or withdraw.
    </p>
</x-auth.layout>
