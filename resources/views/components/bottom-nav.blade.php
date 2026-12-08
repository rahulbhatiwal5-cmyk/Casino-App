@php
    /**
     * The app's main sections. Icons are 24×24 stroke paths.
     *
     * @var list<array{route: string, label: string, icon: string}> $navItems
     */
    $navItems = [
        ['route' => 'jhindi-mindi', 'label' => 'Home', 'icon' => '<path d="M3 11 L12 3.5 L21 11"/><path d="M5.5 9.5 V20 H10 V14.5 H14 V20 H18.5 V9.5"/>'],
        ['route' => 'earn-money', 'label' => 'Earn Money', 'icon' => '<ellipse cx="12" cy="6.5" rx="7" ry="3"/><path d="M5 6.5 V11.5 C5 13.2 8.1 14.5 12 14.5 C15.9 14.5 19 13.2 19 11.5 V6.5"/><path d="M5 11.5 V16.5 C5 18.2 8.1 19.5 12 19.5 C15.9 19.5 19 18.2 19 16.5 V11.5"/>'],
        ['route' => 'my-bets', 'label' => 'My Bets', 'icon' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8.5 8 H15.5 M8.5 12 H15.5 M8.5 16 H12.5"/>'],
        ['route' => 'wallet', 'label' => 'Wallet', 'icon' => '<path d="M4 7 C4 5.9 4.9 5 6 5 H17 V8"/><rect x="4" y="8" width="16" height="11" rx="2"/><path d="M15 12.5 H20 V15.5 H15 C14.2 15.5 13.5 14.8 13.5 14 C13.5 13.2 14.2 12.5 15 12.5 Z"/>'],
        ['route' => 'profile', 'label' => 'Profile', 'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5 C5.5 16.5 8.4 14.5 12 14.5 C15.6 14.5 18.5 16.5 19.5 20.5"/>'],
    ];
@endphp

<style>
    :root { --bottom-nav-height: 62px; }

    .bottom-nav {
        position: fixed;
        z-index: 40;
        left: 50%;
        bottom: 0;
        display: grid;
        grid-template-columns: repeat({{ count($navItems) }}, 1fr);
        width: min(460px, 100%);
        height: calc(var(--bottom-nav-height) + env(safe-area-inset-bottom, 0px));
        padding-bottom: env(safe-area-inset-bottom, 0px);
        transform: translateX(-50%);
        border-top: 2px solid #f5c842;
        border-radius: 16px 16px 0 0;
        background: linear-gradient(180deg, #4a0a0b 0%, #2b0506 70%, #1a0203 100%);
        box-shadow: 0 -8px 24px rgba(0, 0, 0, .55), inset 0 1px 0 rgba(255, 243, 166, .25);
        font-family: 'Poppins', system-ui, sans-serif;
    }

    .bottom-nav-item {
        position: relative;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 3px;
        color: #e9cf9a;
        font-size: 10.5px;
        font-weight: 600;
        line-height: 1.1;
        text-align: center;
        text-decoration: none;
        white-space: nowrap;
    }

    .bottom-nav-item svg {
        width: 23px;
        height: 23px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .bottom-nav-item:hover { color: #fff3a6; }
    .bottom-nav-item:focus-visible { outline: 2px solid #fff3a6; outline-offset: -4px; border-radius: 10px; }

    .bottom-nav-item.is-active { color: #ffe14d; text-shadow: 0 0 10px rgba(255, 225, 77, .45); }
    .bottom-nav-item.is-active svg { filter: drop-shadow(0 0 6px rgba(255, 210, 77, .6)); }
    .bottom-nav-item.is-active::before {
        content: '';
        position: absolute;
        top: -2px;
        left: 22%;
        right: 22%;
        height: 3px;
        border-radius: 0 0 3px 3px;
        background: #ffe14d;
        box-shadow: 0 0 10px #ffe14d;
    }

    @media (max-width: 360px) {
        .bottom-nav-item { font-size: 9.5px; }
    }
</style>

<nav class="bottom-nav" aria-label="Main">
    @foreach ($navItems as $navItem)
        @php($isActive = request()->routeIs($navItem['route'], $navItem['route'].'.*'))
        <a @class(['bottom-nav-item', 'is-active' => $isActive]) href="{{ route($navItem['route']) }}"@if ($isActive) aria-current="page"@endif>
            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $navItem['icon'] !!}</svg>
            <span>{{ $navItem['label'] }}</span>
        </a>
    @endforeach
</nav>
