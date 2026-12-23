@php
    $crownSvg = '<svg viewBox="0 0 64 52" class="icon-svg"><defs><linearGradient id="crownGold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff3a6"/><stop offset=".45" stop-color="#f5c842"/><stop offset="1" stop-color="#b9780f"/></linearGradient></defs><path d="M6 16 L19 32 L32 8 L45 32 L58 16 L53 42 H11 Z" fill="url(#crownGold)" stroke="#8a5a06" stroke-width="2" stroke-linejoin="round"/><rect x="10" y="41" width="44" height="7" rx="2" fill="url(#crownGold)" stroke="#8a5a06" stroke-width="2"/><circle cx="6" cy="14" r="4" fill="#f5c842" stroke="#8a5a06" stroke-width="1.5"/><circle cx="32" cy="6" r="4" fill="#f5c842" stroke="#8a5a06" stroke-width="1.5"/><circle cx="58" cy="14" r="4" fill="#f5c842" stroke="#8a5a06" stroke-width="1.5"/><circle cx="32" cy="30" r="3.5" fill="#e0262f"/><circle cx="20" cy="36" r="2.5" fill="#2f7de0"/><circle cx="44" cy="36" r="2.5" fill="#2f7de0"/></svg>';
    $flagSvg = '<svg viewBox="0 0 52 52" class="icon-svg"><rect x="8" y="4" width="4" height="46" rx="2" fill="#7a4a1c"/><circle cx="10" cy="4" r="3.5" fill="#f5c842"/><path d="M12 7 C22 2 30 13 44 8 L44 28 C30 33 22 22 12 27 Z" fill="#e3262f" stroke="#9c1118" stroke-width="1.5" stroke-linejoin="round"/><path d="M12 7 C22 2 30 13 44 8 L44 13 C30 18 22 7 12 12 Z" fill="#ff5a5f" opacity=".6"/></svg>';

    /** @var array<int, array{key: string, label: string, icon: string}> $symbols */
    $symbols = [
        ['key' => 'chidi', 'label' => 'Chidi', 'icon' => '<span class="suit suit-black">&#9827;</span>'],
        ['key' => 'taj', 'label' => 'Taj', 'icon' => $crownSvg],
        ['key' => 'lal-paan', 'label' => 'Lal Paan', 'icon' => '<span class="suit suit-red">&#9829;</span>'],
        ['key' => 'hukum', 'label' => 'Hukum', 'icon' => '<span class="suit suit-black">&#9824;</span>'],
        ['key' => 'flag', 'label' => 'Flag', 'icon' => $flagSvg],
        ['key' => 'eent', 'label' => 'Eent', 'icon' => '<span class="suit suit-red">&#9830;</span>'],
    ];

    $playerName = auth()->user()?->name ?? 'Guest';
    $playerInitial = auth()->check() ? mb_strtoupper(mb_substr($playerName, 0, 1)) : '?';

    $walletIconPath ='<path d="M4 7 C4 5.9 4.9 5 6 5 H17 V8"/><rect x="4" y="8" width="16" height="11" rx="2"/><path d="M15 12.5 H20 V15.5 H15 C14.2 15.5 13.5 14.8 13.5 14 C13.5 13.2 14.2 12.5 15 12.5 Z"/>';

    /**
     * Side menu links. Icons are 24×24 stroke paths; "opens" names a dialog on this page instead of a URL.
     *
     * @var list<array{label: string, icon: string, href?: string, opens?: string}> $menuItems
     */
    $menuItems = auth()->check()
        ? [
            ['label' => 'My Profile', 'href' => route('profile'), 'icon' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 20.5 C5.5 16.5 8.4 14.5 12 14.5 C15.6 14.5 18.5 16.5 19.5 20.5"/>'],
            ['label' => 'Wallet', 'href' => route('wallet'), 'icon' => $walletIconPath],
            ['label' => 'Add Money', 'href' => route('wallet.deposits.create'), 'icon' => '<circle cx="12" cy="12" r="8.5"/><path d="M12 8 V16 M8 12 H16"/>'],
            ['label' => 'Withdraw', 'href' => route('wallet.withdrawals.create'), 'icon' => '<path d="M12 4 V15 M7.5 10.5 L12 15 L16.5 10.5"/><path d="M4.5 19.5 H19.5"/>'],
            ['label' => 'My Bets', 'href' => route('my-bets'), 'icon' => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8.5 8 H15.5 M8.5 12 H15.5 M8.5 16 H12.5"/>'],
            ['label' => 'Invite & Earn', 'href' => route('earn-money'), 'icon' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v8.5h14V12M12 8v12.5M12 8C10.5 4 7 4 7 6s2.5 2 5 2Zm0 0c1.5-4 5-4 5-2s-2.5 2-5 2Z"/>'],
            ['label' => 'Result History', 'opens' => 'historyDialog', 'icon' => '<path d="M3.5 12 A8.5 8.5 0 1 0 6 6"/><path d="M3 3.5 V7.5 H7"/><path d="M12 7.5 V12 L15 14"/>'],
            ['label' => 'How to Play', 'href' => route('help').'#how-to-play', 'icon' => '<rect x="4" y="4" width="16" height="16" rx="3"/><circle cx="9" cy="9" r="1.2" fill="currentColor"/><circle cx="15" cy="15" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/>'],
            ['label' => 'Help Center', 'href' => route('help'), 'icon' => '<circle cx="12" cy="12" r="8.5"/><path d="M9.6 9.5 A2.5 2.5 0 1 1 12 12.5 V14"/><circle cx="12" cy="17" r=".8" fill="currentColor"/>'],
            ['label' => 'Report a Problem', 'href' => route('report.create'), 'icon' => '<path d="M5 21 V4"/><path d="M5 4.5 H17 L14.5 8.5 L17 12.5 H5"/>'],
        ]
        : [
            ['label' => 'Login', 'href' => route('login'), 'icon' => '<path d="M14 3h4.5A2.5 2.5 0 0 1 21 5.5v13a2.5 2.5 0 0 1-2.5 2.5H14"/><path d="m9.5 16.5 4.5-4.5-4.5-4.5M14 12H2.5"/>'],
            ['label' => 'Create Account', 'href' => route('register'), 'icon' => '<circle cx="9" cy="8" r="4"/><path d="M2 20.5 C3 16.5 5.6 14.5 9 14.5 C12.4 14.5 15 16.5 16 20.5"/><path d="M19 8 V14 M16 11 H22"/>'],
            ['label' => 'Result History', 'opens' => 'historyDialog', 'icon' => '<path d="M3.5 12 A8.5 8.5 0 1 0 6 6"/><path d="M3 3.5 V7.5 H7"/><path d="M12 7.5 V12 L15 14"/>'],
            ['label' => 'How to Play', 'href' => route('help').'#how-to-play', 'icon' => '<rect x="4" y="4" width="16" height="16" rx="3"/><circle cx="9" cy="9" r="1.2" fill="currentColor"/><circle cx="15" cy="15" r="1.2" fill="currentColor"/><circle cx="12" cy="12" r="1.2" fill="currentColor"/>'],
            ['label' => 'Help Center', 'href' => route('help'), 'icon' => '<circle cx="12" cy="12" r="8.5"/><path d="M9.6 9.5 A2.5 2.5 0 1 1 12 12.5 V14"/><circle cx="12" cy="17" r=".8" fill="currentColor"/>'],
        ];

    $chips = [
        ['value' => 10, 'color' => 'purple'],
        ['value' => 50, 'color' => 'orange'],
        ['value' => 100, 'color' => 'blue'],
        ['value' => 500, 'color' => 'red'],
    ];

    /** @var array{stateUrl: string, betUrl: string, loginUrl: string, registerUrl: string, isSignedIn: bool, minBet: int, maxBetsPerRound: int, hopMs: int, bettorsUrl: string, leaderboardUrl: string} $gameConfig */
    $gameConfig = [
        'stateUrl' => route('game.state'),
        'betUrl' => route('game.bets.store'),
        'loginUrl' => route('login'),
        'registerUrl' => route('register'),
        'isSignedIn' => auth()->check(),
        'minBet' => config('game.min_bet'),
        'maxBetsPerRound' => config('game.max_bets_per_round'),
        'hopMs' => config('game.timing.hop') * 1000,
        'bettorsUrl' => route('game.symbols.bettors', ['symbol' => '__SYMBOL__']),
        'leaderboardUrl' => route('game.leaderboard'),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Jhindi Mindi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lilita+One&family=Poppins:wght@600;800&display=swap" rel="stylesheet">
    @vite('resources/js/jhindi-mindi/dice-scene.js')
    <style>
        :root {
            --gold-1: #fff3a6;
            --gold-2: #f5c842;
            --gold-3: #b9780f;
            --maroon: #3a0608;
            --maroon-2: #5c0c10;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        /* The game is exactly one screen tall: everything fits above the bottom navigation, nothing scrolls. */
        body {
            height: 100vh;
            height: 100dvh;
            overflow: hidden;
            display: flex;
            justify-content: center;
            background: #120203;
            font-family: 'Poppins', system-ui, sans-serif;
            color: #fff;
            -webkit-tap-highlight-color: transparent;
        }

        .stage {
            position: relative;
            width: 100%;
            max-width: 460px;
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: none;
            padding: 12px 14px calc(var(--bottom-nav-height, 62px) + env(safe-area-inset-bottom, 0px) + 6px);
            background:
                radial-gradient(ellipse 70% 45% at 50% 35%, #7a1a14 0%, transparent 70%),
                radial-gradient(ellipse at 50% 100%, #2a0405 0%, transparent 60%),
                linear-gradient(180deg, #4a0a0b 0%, #2b0506 60%, #1a0203 100%);
        }

        .stage::-webkit-scrollbar { display: none; }

        @media (min-width: 520px) {
            .stage { box-shadow: 0 0 60px rgba(245, 200, 66, .15); }
        }

        /* Curtains */
        .curtain {
            position: absolute;
            top: 0;
            bottom: 0;
            width: 70px;
            z-index: 0;
            background: repeating-linear-gradient(90deg, #6d0a0f 0 6px, #b3141c 10px, #e0262f 13px, #a3111a 18px, #6d0a0f 24px);
            box-shadow: inset 0 -40px 40px rgba(0, 0, 0, .5);
        }

        .curtain.left { left: 0; clip-path: polygon(0 0, 100% 0, 60% 30%, 35% 60%, 30% 100%, 0 100%); }
        .curtain.right { right: 0; clip-path: polygon(0 0, 100% 0, 100% 100%, 70% 100%, 65% 60%, 40% 30%); }

        .valance {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 16px;
            z-index: 1;
            background: repeating-radial-gradient(circle at 20px -6px, #c0161f 0 18px, #7a0b10 19px 22px);
            background-size: 40px 16px;
            border-bottom: 2px solid var(--gold-3);
        }

        /* Pillars */
        .pillar {
            position: absolute;
            top: 70px;
            bottom: calc(var(--bottom-nav-height, 62px) + 150px);
            width: 26px;
            z-index: 1;
            border-radius: 4px;
            background: linear-gradient(90deg, #6b4307, var(--gold-2) 30%, var(--gold-1) 45%, var(--gold-2) 60%, #6b4307);
            box-shadow: 0 0 18px rgba(0, 0, 0, .6);
        }

        .pillar::before, .pillar::after {
            content: '';
            position: absolute;
            left: -6px;
            right: -6px;
            height: 14px;
            border-radius: 3px;
            background: linear-gradient(90deg, #6b4307, var(--gold-2) 30%, var(--gold-1) 45%, var(--gold-2) 60%, #6b4307);
        }

        .pillar::before { top: -8px; }
        .pillar::after { bottom: -8px; }
        .pillar.left { left: 12px; }
        .pillar.right { right: 12px; }

        .content { position: relative; z-index: 2; flex: 1 0 auto; display: flex; flex-direction: column; }

        /* Top bar */
        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            margin-top: 6px;
        }

        /* Left side of the top bar: player name chip and wallet balance. The menu button sits on the right. */
        .topbar-player { display: flex; align-items: center; gap: 7px; min-width: 0; }

        .player-chip {
            display: flex;
            align-items: center;
            gap: 7px;
            min-width: 0;
            padding: 3px 12px 3px 3px;
            border-radius: 999px;
            border: 1.5px solid var(--gold-2);
            background: linear-gradient(180deg, rgba(122, 26, 20, .9), rgba(42, 4, 5, .9));
            box-shadow: 0 0 10px rgba(245, 200, 66, .3), inset 0 1px 0 rgba(255, 243, 166, .25);
        }

        .player-avatar {
            flex-shrink: 0;
            display: grid;
            place-items: center;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(180deg, var(--gold-1) 0%, var(--gold-2) 50%, var(--gold-3) 100%);
            box-shadow: 0 0 0 2px #3a0608, 0 0 0 3.5px var(--gold-2), 0 0 10px rgba(255, 214, 92, .6);
            color: #4a1c00;
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-size: 16px;
            line-height: 1;
        }

        .player-text { display: grid; min-width: 0; line-height: 1.05; }
        .player-text small { font-size: 8.5px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: #e9cf9a; }

        .player-name {
            min-width: 0;
            max-width: 96px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-size: 15px;
            letter-spacing: .02em;
            background: linear-gradient(180deg, var(--gold-1) 15%, var(--gold-2) 55%, #d99a10 90%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            filter: drop-shadow(0 1px 0 #5a2a00);
        }

        .balance-add {
            display: grid;
            place-items: center;
            width: 17px;
            height: 17px;
            margin-left: 2px;
            border-radius: 50%;
            background: linear-gradient(180deg, #8dff97, #2fa53c);
            color: #06320c;
            font-size: 15px;
            font-weight: 800;
            line-height: 1;
        }

        .menu-button {
            flex-shrink: 0;
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            border: 1.5px solid var(--gold-2);
            background: linear-gradient(180deg, #5c0c10, #2a0405);
            box-shadow: 0 0 8px rgba(245, 200, 66, .25);
            color: var(--gold-1);
            cursor: pointer;
        }
        .menu-button svg { width: 20px; height: 20px; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; }
        .menu-button:focus-visible { outline: 2px solid var(--gold-1); outline-offset: 2px; }

        .balance {
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px 4px 7px;
            border-radius: 999px;
            background: rgba(0, 0, 0, .5);
            border: 1px solid var(--gold-3);
            color: var(--gold-1);
            font-weight: 800;
            font-variant-numeric: tabular-nums;
        }
        .balance svg { width: 16px; height: 16px; fill: none; stroke: var(--gold-2); stroke-width: 1.9; stroke-linecap: round; stroke-linejoin: round; }

        a.balance { text-decoration: none; }
        a.balance:focus-visible { outline: 2px solid var(--gold-1); outline-offset: 2px; }

        /* Wagering the player still has to bet before withdrawing, just left of the menu button. */
        .wagering-strip {
            flex-shrink: 0;
            display: grid;
            justify-items: center;
            padding: 2px 9px;
            border-radius: 10px;
            border: 1px dashed rgba(255, 211, 107, .7);
            background: rgba(0, 0, 0, .5);
            color: #ffd9a0;
            line-height: 1.1;
            text-decoration: none;
        }
        .wagering-strip small { font-size: 8.5px; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; }
        .wagering-strip b { color: #ffd36b; font-size: 12.5px; font-weight: 800; font-variant-numeric: tabular-nums; }
        .wagering-strip[hidden] { display: none; }
        .wagering-strip:focus-visible { outline: 2px solid var(--gold-1); outline-offset: 2px; }

        /* Current round number, centred just under the Flag tile. */
        .round-badge {
            align-self: center;
            margin-top: 6px;
            padding: 1px 12px;
            border-radius: 999px;
            border: 1px solid rgba(245, 200, 66, .55);
            background: rgba(0, 0, 0, .5);
            color: var(--gold-1);
            font-size: 11.5px;
            font-weight: 800;
            letter-spacing: .03em;
            font-variant-numeric: tabular-nums;
            position: relative;
            z-index: 5;
        }

        /*
         * Side menu: the dialog covers the screen and fades its own dark overlay in, while the panel
         * slides in from the right edge of the game screen. JS toggles "is-open" one frame after
         * showModal() so both transitions run, and waits for them before close(). Only opacity and
         * transform animate (no blur), so it stays smooth over the live 3D dice.
         */
        .menu-dialog {
            position: fixed;
            inset: 0;
            width: 100%;
            max-width: none;
            height: 100%;
            max-height: none;
            margin: 0;
            padding: 0;
            border: 0;
            background: transparent;
            color: #fff;
            overflow: hidden;
        }
        .menu-dialog::backdrop { background: transparent; }
        .menu-overlay {
            position: absolute;
            inset: 0;
            background: rgba(10, 0, 0, .72);
            opacity: 0;
            transition: opacity .3s ease;
        }
        .menu-panel {
            position: absolute;
            top: 0;
            bottom: 0;
            right: max(0px, calc((100% - 460px) / 2));
            width: min(300px, 84vw);
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 16px 12px 18px;
            border-left: 2px solid var(--gold-2);
            border-radius: 20px 0 0 20px;
            background:
                radial-gradient(ellipse 90% 40% at 100% 0%, #7a1a14 0%, transparent 70%),
                linear-gradient(180deg, #4a0a0b 0%, #2b0506 60%, #1a0203 100%);
            box-shadow: -12px 0 40px rgba(0, 0, 0, .6);
            transform: translateX(calc(100% + 40px));
            transition: transform .32s cubic-bezier(.32, .72, 0, 1);
            will-change: transform;
        }
        .menu-dialog.is-open .menu-overlay { opacity: 1; }
        .menu-dialog.is-open .menu-panel { transform: translateX(0); }
        @media (prefers-reduced-motion: reduce) {
            .menu-overlay, .menu-panel { transition: none; }
        }

        .menu-head { display: flex; align-items: center; gap: 10px; padding: 0 2px 14px; border-bottom: 1px solid rgba(245, 200, 66, .3); }
        .menu-avatar { flex-shrink: 0; display: grid; place-items: center; width: 44px; height: 44px; border-radius: 50%; background: linear-gradient(180deg, var(--gold-1), var(--gold-2) 50%, var(--gold-3)); color: #3a1600; font-size: 20px; font-weight: 800; }
        .menu-who { flex: 1; min-width: 0; display: grid; }
        .menu-who b { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 15px; }
        .menu-who small { font-size: 11.5px; color: #e9cf9a; }
        .menu-close { flex-shrink: 0; width: 32px; height: 32px; border-radius: 50%; border: 1.5px solid var(--gold-3); background: rgba(0, 0, 0, .35); color: var(--gold-1); font-size: 20px; line-height: 1; cursor: pointer; }

        .menu-list { display: grid; gap: 2px; margin-top: 10px; }
        .menu-list form { display: contents; }
        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            width: 100%;
            padding: 10px 10px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: var(--gold-1);
            font: inherit;
            font-size: 14px;
            font-weight: 600;
            text-align: left;
            text-decoration: none;
            cursor: pointer;
        }
        .menu-item svg { flex-shrink: 0; width: 21px; height: 21px; fill: none; stroke: var(--gold-2); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .menu-item:hover { background: rgba(245, 200, 66, .12); }
        .menu-item:focus-visible, .menu-close:focus-visible { outline: 2px solid #ffe14d; outline-offset: 1px; }
        .menu-item.is-admin { color: #ffcf7a; }
        .menu-item.is-logout { margin-top: 6px; border-top: 1px solid rgba(245, 200, 66, .2); border-radius: 0 0 10px 10px; color: #ffb3b3; }
        .menu-item.is-logout svg { stroke: #ff8a8a; }
        .menu-note { margin-top: auto; padding-top: 14px; font-size: 11px; text-align: center; color: #ffd9a0; }
        .menu-note b { color: #ffe14d; }

        /* Header: title with the countdown centred under it, the live players button on the left. */
        .header { position: relative; text-align: center; margin-top: 4px; }
        .header .timer { margin-top: 4px; }

        /* Round "live" button under the balance: how many people (players and bots) are in this round. */
        .live-button {
            position: absolute;
            top: 0;
            left: 0;
            z-index: 3;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 54px;
            height: 54px;
            border-radius: 50%;
            border: 2px solid var(--gold-2);
            background: radial-gradient(circle at 50% 30%, #8f1d15 0%, #4a0a0c 60%, #1e0203 100%);
            box-shadow: inset 0 0 0 2px #3a0608, 0 0 14px rgba(245, 200, 66, .45), 0 4px 10px rgba(0, 0, 0, .5);
            color: #fff;
            font-family: inherit;
            cursor: pointer;
        }
        .live-button:hover { box-shadow: inset 0 0 0 2px #3a0608, 0 0 20px rgba(255, 225, 77, .7), 0 4px 10px rgba(0, 0, 0, .5); }
        .live-button:focus-visible { outline: 3px solid var(--gold-1); outline-offset: 2px; }
        .live-button .live-label { display: flex; align-items: center; gap: 3px; font-size: 8.5px; font-weight: 800; letter-spacing: .08em; color: #7dff8a; }
        .live-button .live-dot { width: 6px; height: 6px; border-radius: 50%; background: #2ee25a; box-shadow: 0 0 6px #2ee25a; animation: live-blink 1.2s ease-in-out infinite alternate; }
        .live-button .live-count { font-size: 17px; font-weight: 800; line-height: 1.05; color: var(--gold-1); font-variant-numeric: tabular-nums; }

        @keyframes live-blink { to { opacity: .25; } }
        .header .crown { width: 30px; height: 24px; margin: 0 auto; display: block; }

        /* Site name: a gold "jhindimindi.com" with a slow shine passing over it and a fine line fading out on each side. */
        .title {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-top: 2px;
            font-size: min(var(--title-size, 28px), calc((100vw - 130px) / 8.5));
            line-height: 1.15;
            white-space: nowrap;
        }
        .title::before, .title::after {
            content: '';
            flex-shrink: 0;
            width: var(--title-line, 34px);
            height: 2px;
            border-radius: 2px;
            background: linear-gradient(90deg, transparent, var(--gold-2) 70%, var(--gold-1));
            box-shadow: 0 0 6px rgba(245, 200, 66, .45);
        }
        .title::after { transform: scaleX(-1); }
        .title-text { filter: drop-shadow(0 2px 0 #5a2a00) drop-shadow(0 0 10px rgba(245, 200, 66, .35)); }
        .title-name, .title-tld {
            background: linear-gradient(100deg, var(--gold-2) 0%, var(--gold-2) 38%, #fffbe0 50%, var(--gold-2) 62%, var(--gold-2) 100%);
            background-size: 200% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: title-shine 5s linear infinite;
        }
        .title-name { font-family: 'Poppins', sans-serif; font-weight: 800; letter-spacing: .01em; }
        .title-tld { font-family: 'Poppins', sans-serif; font-size: .78em; font-weight: 600; opacity: .85; }

        @keyframes title-shine { to { background-position: -200% 0; } }

        @media (prefers-reduced-motion: reduce) {
            .title-name, .title-tld { animation: none; }
        }

        .timer {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 3px 5px 3px 12px;
            border-radius: 12px;
            background: linear-gradient(180deg, #1a0a05, #000);
            border: 2px solid var(--gold-2);
            box-shadow: 0 0 10px rgba(245, 200, 66, .3);
            font-weight: 800;
            font-size: 15px;
            white-space: nowrap;
        }

        .timer .time {
            padding: 1px 10px;
            border-radius: 8px;
            background: linear-gradient(180deg, #2a1a00, #000);
            border: 1px solid var(--gold-3);
            color: #ffe14d;
            font-variant-numeric: tabular-nums;
            min-width: 64px;
            text-align: center;
        }

        /* Results history button, just under the bottom-right (Eent) tile; it sits above the 3D dice canvas. */
        .history-button {
            position: absolute;
            top: 0;
            right: 26px;
            z-index: 5;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 999px;
            border: 1.5px solid var(--gold-2);
            background: linear-gradient(180deg, #5c0c10, #2a0405);
            box-shadow: 0 0 10px rgba(245, 200, 66, .25);
            color: var(--gold-1);
            font-family: inherit;
            font-size: 12.5px;
            font-weight: 800;
            cursor: pointer;
        }
        .history-button svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
        .history-button:hover { background: linear-gradient(180deg, #7a1a14, #3a0608); }
        .history-button:focus-visible { outline: 3px solid var(--gold-1); outline-offset: 2px; }

        .timer.urgent .time { color: #ff5a5a; animation: pulse .5s ease-in-out infinite alternate; }

        @keyframes pulse { to { transform: scale(1.08); } }

        /* Symbol board */
        .board {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin: 8px 26px 0;
        }

        .tile {
            --tile-glow: rgba(245, 200, 66, .22);
            --tile-h: clamp(72px, 12.5vh, 108px);
            --tile-pot-h: 22px;
            --tile-label-h: 16px;
            --tile-gap: 3px;
            --tile-pad-b: 7px;
            --tile-icon: clamp(16px, calc(var(--tile-h) - var(--tile-pot-h) - var(--tile-label-h) - 2 * var(--tile-gap) - var(--tile-pad-b) - 4px), 46px);
            position: relative;
            min-width: 0;
            height: var(--tile-h);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            gap: var(--tile-gap);
            padding: calc(var(--tile-pot-h) + var(--tile-gap)) 4px var(--tile-pad-b);
            overflow: hidden;
            border-radius: 14px;
            cursor: pointer;
            background:
                radial-gradient(circle at 50% 42%, rgba(255, 214, 102, .28) 0%, transparent 46%),
                radial-gradient(circle at 50% 30%, #8f1d15 0%, #4a0a0c 58%, #1e0203 100%);
            border: 2px solid var(--gold-2);
            box-shadow:
                inset 0 0 0 2px #3a0608,
                inset 0 0 0 3px var(--gold-3),
                inset 0 -12px 18px rgba(0, 0, 0, .45),
                0 6px 12px rgba(0, 0, 0, .55),
                0 0 14px var(--tile-glow);
            color: #fff;
            font-family: inherit;
            font-weight: 800;
            font-size: 14px;
            letter-spacing: .3px;
            text-shadow: 0 1px 2px #000;
            transition: transform .15s, box-shadow .15s;
        }

        /* A soft gold shine sweeps across each tile in turn. */
        .tile::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(115deg, transparent 35%, rgba(255, 240, 180, .2) 50%, transparent 65%);
            transform: translateX(-130%);
            animation: tile-shine 5s ease-in-out infinite;
            animation-delay: calc(var(--tile-index, 0) * .4s);
            pointer-events: none;
        }

        @keyframes tile-shine {
            0%, 62% { transform: translateX(-130%); }
            100% { transform: translateX(130%); }
        }

        .tile:hover { transform: translateY(-3px); --tile-glow: rgba(255, 225, 77, .5); }
        .tile:active { transform: translateY(0) scale(.97); }
        .tile:focus-visible { outline: 3px solid var(--gold-1); outline-offset: 2px; }
        .tile.selected {
            background:
                radial-gradient(circle at 50% 42%, rgba(255, 225, 77, .4) 0%, transparent 50%),
                radial-gradient(circle at 50% 30%, #a3261a 0%, #5c0c10 58%, #2a0405 100%);
            --tile-glow: rgba(255, 220, 80, .8);
        }
        .tile.winner { animation: win-glow .4s ease-in-out 6 alternate; }

        @keyframes win-glow { to { box-shadow: 0 0 28px #ffe14d, inset 0 0 22px rgba(255, 225, 77, .65); } }

        .tile .icon {
            height: var(--tile-icon);
            display: flex;
            align-items: center;
            justify-content: center;
            filter: drop-shadow(0 3px 4px rgba(0, 0, 0, .65));
        }
        .tile .icon .suit { font-size: var(--tile-icon); }
        .tile .icon-svg { width: var(--tile-icon); height: var(--tile-icon); }
        .tile .tile-label {
            max-width: 100%;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            line-height: var(--tile-label-h);
        }

        /* Total staked on the symbol this round, by everyone. */
        .tile .pot {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: var(--tile-pot-h);
            padding: 0 4px;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
            line-height: calc(var(--tile-pot-h) - 1px);
            background: linear-gradient(180deg, #fff0a0, #f5c842 45%, #c4860f);
            border-bottom: 1px solid #fff3a6;
            color: #3a0608;
            font-size: 13px;
            font-weight: 800;
            text-shadow: 0 1px 0 rgba(255, 255, 255, .45);
            font-variant-numeric: tabular-nums;
        }
        .tile .pot.is-empty { background: linear-gradient(180deg, #6b4a1c, #3d2508); color: #e9cf9a; text-shadow: none; }
        .tile .pot.bump { animation: pot-bump .35s ease-out; }

        @keyframes pot-bump { 40% { transform: scale(1.12); filter: brightness(1.25); } }

        /* What the signed-in player has on this symbol. */
        .tile .bet-badge {
            position: absolute;
            top: calc(var(--tile-pot-h) + 2px);
            right: 4px;
            padding: 1px 6px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 800;
            background: linear-gradient(180deg, #7dff8a, #2fa53c);
            color: #062b0b;
            text-shadow: none;
            border: 1px solid #c8ffce;
        }

        .suit { font-size: 28px; line-height: 1; text-shadow: 0 1px 2px rgba(0, 0, 0, .6); }
        .suit-red { color: #ff2a35; }
        .suit-black { color: #111; text-shadow: 0 0 1px #fff, 0 0 3px rgba(255, 255, 255, .7); }

        /* Dice */
        .dice-area { position: relative; flex: 1 1 auto; min-height: 100px; max-height: 260px; margin-top: 7px; }

        .platform {
            position: absolute;
            left: 50%;
            bottom: 0;
            width: 92%;
            height: 60px;
            transform: translateX(-50%);
            border-radius: 50%;
            background: radial-gradient(ellipse at 50% 35%, #8a3a1a 0%, #4a1408 55%, #1e0503 100%);
            border-top: 3px solid var(--gold-2);
            box-shadow: 0 0 30px rgba(255, 180, 60, .35), 0 10px 20px rgba(0, 0, 0, .6);
        }

        .dice-row {
            position: absolute;
            left: 0;
            right: 0;
            top: 6px;
            display: flex;
            justify-content: center;
            gap: 22px;
        }

        .die {
            width: 86px;
            height: 86px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(145deg, #ffffff 0%, #f2ede4 55%, #cfc7b8 100%);
            box-shadow: inset -6px -8px 12px rgba(0, 0, 0, .18), inset 4px 4px 8px rgba(255, 255, 255, .9), 0 12px 14px rgba(0, 0, 0, .55);
        }

        .die .suit { font-size: 58px; text-shadow: none; }
        .die .suit-black { color: #111; text-shadow: none; }
        .die .icon-svg { width: 60px; height: 60px; }
        .die.rolling { animation: roll .25s linear infinite; }

        @keyframes roll {
            0% { transform: translateY(0) rotate(0); }
            25% { transform: translateY(-14px) rotate(12deg); }
            50% { transform: translateY(0) rotate(0); }
            75% { transform: translateY(-8px) rotate(-12deg); }
            100% { transform: translateY(0) rotate(0); }
        }

        /*
         * Three.js dice (the flat .dice-row stays as a fallback when WebGL is unavailable).
         * The canvas reaches up over the symbol board so dice can fall in from the top;
         * pointer-events: none keeps the tiles underneath clickable.
         */
        .dice-canvas {
            position: absolute;
            z-index: 3;
            top: -230px;
            left: -16px;
            width: calc(100% + 32px);
            height: calc(100% + 270px);
            display: none;
            pointer-events: none;
        }

        /* The 3D mat reaches 40px below the box (TABLE_ZONE_EXTRA_PX in dice-scene.js). */
        .dice-area.has-3d-dice { min-height: 120px; margin-bottom: 40px; }
        .dice-area.has-3d-dice .platform { display: none; }
        .dice-area.has-3d-dice .dice-canvas { display: block; }
        .dice-area.has-3d-dice .dice-row { display: none; }

        .play-controls { margin-top: auto; }

        .message {
            min-height: 20px;
            margin-top: 6px;
            text-align: center;
            font-size: 13px;
            font-weight: 800;
            color: var(--gold-1);
        }

        .message.win { color: #7dff8a; }
        .message.lose { color: #ff8a8a; }

        /* Demo disclaimer */
        .demo-banner {
            margin: 4px 16px 0;
            padding: 4px 8px;
            border-radius: 8px;
            border: 1px dashed #ffb347;
            background: rgba(0, 0, 0, .55);
            color: #ffd9a0;
            font-size: 10px;
            line-height: 1.3;
            text-align: center;
        }
        .demo-banner b { color: #ffe14d; }

        .topbar-actions { display: flex; gap: 6px; align-items: center; }
        .topbar-actions form { display: contents; }
        .topbar-link {
            padding: 4px 12px;
            border-radius: 999px;
            background: rgba(0, 0, 0, .5);
            border: 1px solid var(--gold-3);
            color: var(--gold-1);
            text-decoration: none;
        }
        .topbar-link:focus-visible { outline: 2px solid var(--gold-1); outline-offset: 2px; }

        /* Symbol info popup (who bet on this symbol) */
        .symbol-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 14px; }
        .symbol-stat {
            padding: 12px 8px;
            border-radius: 10px;
            text-align: center;
            background: rgba(0, 0, 0, .35);
            border: 1px solid var(--gold-3);
        }
        .symbol-stat .value { display: block; font-size: 24px; font-weight: 800; color: var(--gold-1); font-variant-numeric: tabular-nums; }
        .symbol-stat .label { font-size: 12px; color: #e9cf9a; }
        .symbol-info-icon { display: flex; justify-content: center; margin-top: 8px; height: 40px; }
        .symbol-info-icon .suit { font-size: 40px; }
        .symbol-info-icon .icon-svg { width: 40px; height: 40px; }
        .symbol-info-note { margin-top: 10px; text-align: center; font-size: 12.5px; color: #e9cf9a; min-height: 18px; }

        .bettors { margin-top: 12px; border: 1px solid var(--gold-3); border-radius: 10px; background: rgba(0, 0, 0, .35); overflow: hidden; }
        .bettors-head {
            display: flex;
            justify-content: space-between;
            padding: 6px 12px;
            background: rgba(245, 200, 66, .12);
            color: #e9cf9a;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .5px;
            text-transform: uppercase;
        }
        .bettor-list {
            list-style: none;
            max-height: 210px;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
            scrollbar-color: var(--gold-3) transparent;
        }
        .bettor-list li {
            display: grid;
            grid-template-columns: 26px 1fr auto;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-top: 1px solid rgba(245, 200, 66, .12);
            font-size: 13.5px;
            color: #fff;
        }
        .bettor-list li:first-child { border-top: 0; }
        .bettor-list .rank { color: #c9a35a; font-size: 11px; font-weight: 800; }
        .bettor-list .name { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
        .bettor-list .amount { color: var(--gold-1); font-weight: 800; font-variant-numeric: tabular-nums; }
        .bettor-list li.is-you { background: rgba(125, 255, 138, .12); }
        .bettor-list li.is-you .name { color: #7dff8a; }
        .bettor-list .empty { display: block; padding: 16px 12px; text-align: center; color: #c9a35a; }
        .leaderboard-list { max-height: min(340px, 52dvh); }
        .leaderboard-list li { row-gap: 5px; }
        .leaderboard-list .bet-chips { grid-column: 2 / -1; display: flex; flex-wrap: wrap; gap: 5px; }
        .leaderboard-list .bet-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px 2px 3px;
            border-radius: 999px;
            border: 1px solid rgba(245, 200, 66, .45);
            background: linear-gradient(180deg, rgba(122, 26, 20, .75), rgba(42, 4, 5, .75));
            font-size: 11.5px;
            line-height: 1.2;
        }
        .leaderboard-list .bet-chip-icon { display: grid; place-items: center; width: 20px; height: 20px; border-radius: 50%; background: linear-gradient(145deg, #ffffff, #e6dcc8); box-shadow: 0 0 0 1px rgba(245, 200, 66, .6); }
        .leaderboard-list .bet-chip-icon .suit { font-size: 14px; line-height: 1; text-shadow: none; }
        .leaderboard-list .bet-chip-icon .suit-black { color: #111; }
        .leaderboard-list .bet-chip-icon .icon-svg { width: 15px; height: 15px; }
        .leaderboard-list .bet-chip-label { color: #e9cf9a; font-weight: 600; }
        .leaderboard-list .bet-chip-amount { color: var(--gold-1); font-weight: 800; font-variant-numeric: tabular-nums; }
        .leaderboard-list li:nth-child(1) .rank { color: #ffd700; }
        .leaderboard-list li:nth-child(2) .rank { color: #e0e0e0; }
        .leaderboard-list li:nth-child(3) .rank { color: #e8a060; }
        .live-summary { display: flex; align-items: center; justify-content: center; gap: 6px; margin-top: 10px; font-size: 14px; font-weight: 800; color: #fff; }
        .live-summary .live-dot { width: 8px; height: 8px; border-radius: 50%; background: #2ee25a; box-shadow: 0 0 6px #2ee25a; }

        /* Win popup: rotating light rays behind a gold-framed card with a ribbon title. */
        .win-pop {
            position: fixed;
            inset: 0;
            z-index: 50;
            display: grid;
            place-items: center;
            padding: 16px;
            overflow: hidden;
            background: radial-gradient(circle at 50% 42%, rgba(120, 20, 10, .55) 0%, rgba(8, 0, 0, .9) 65%);
            animation: win-fade .25s ease-out;
        }
        .win-pop[hidden] { display: none; }

        .win-rays {
            position: absolute;
            top: 42%;
            left: 50%;
            width: 760px;
            height: 760px;
            margin: -380px 0 0 -380px;
            border-radius: 50%;
            background: repeating-conic-gradient(from 0deg, rgba(255, 214, 90, .24) 0deg 9deg, transparent 9deg 24deg);
            -webkit-mask-image: radial-gradient(circle, #000 0%, transparent 62%);
            mask-image: radial-gradient(circle, #000 0%, transparent 62%);
            pointer-events: none;
            animation: win-rays-spin 18s linear infinite;
        }

        .win-card {
            position: relative;
            width: min(272px, 100%);
            margin-top: 30px;
            padding: 30px 14px 13px;
            border: 3px solid transparent;
            border-radius: 24px;
            text-align: center;
            background:
                radial-gradient(ellipse 100% 55% at 50% 0%, #9a2a18 0%, transparent 70%) padding-box,
                linear-gradient(180deg, #4f0b0c 0%, #2a0405 100%) padding-box,
                linear-gradient(135deg, #fff3a6 0%, #c98a12 22%, #fff3a6 45%, #b9780f 70%, #fff3a6 100%) border-box;
            box-shadow: 0 0 0 5px rgba(58, 6, 8, .9), 0 0 60px rgba(255, 200, 60, .45), 0 24px 50px rgba(0, 0, 0, .7);
            animation: win-pop-in .6s cubic-bezier(.2, 1.4, .4, 1);
        }

        /* A light sweep across the card; clipped to the card so it doesn't spill out. */
        .win-shine {
            position: absolute;
            inset: 0;
            border-radius: 21px;
            overflow: hidden;
            pointer-events: none;
        }
        .win-shine::after {
            content: '';
            position: absolute;
            top: -20%;
            left: -60%;
            width: 40%;
            height: 140%;
            background: linear-gradient(90deg, transparent, rgba(255, 240, 180, .16), transparent);
            transform: skewX(-20deg);
            animation: win-shine 3.2s ease-in-out .7s infinite;
        }

        /* Little stars twinkling inside the card, mostly around its edges. */
        .win-star {
            position: absolute;
            top: var(--star-y);
            left: var(--star-x);
            width: var(--star-size);
            height: var(--star-size);
            opacity: 0;
            pointer-events: none;
            filter: drop-shadow(0 0 2px #f5c842) drop-shadow(0 0 4px rgba(217, 154, 16, .9));
            animation: win-twinkle var(--star-time) ease-in-out var(--star-delay) infinite;
        }
        /* The star shape sits on a pseudo-element so the glow above isn't clipped away with it. */
        .win-star::before {
            content: '';
            position: absolute;
            inset: 0;
            background: radial-gradient(circle, #fff3a6 0%, #f5c842 40%, #d99a10 100%);
            clip-path: polygon(50% 0, 61% 39%, 100% 50%, 61% 61%, 50% 100%, 39% 61%, 0 50%, 39% 39%);
        }

        .win-crown {
            position: absolute;
            top: -42px;
            left: 50%;
            width: 64px;
            height: 52px;
            margin-left: -32px;
            filter: drop-shadow(0 0 14px rgba(255, 214, 90, .75)) drop-shadow(0 4px 4px rgba(0, 0, 0, .5));
            animation: win-crown-bob 1.8s ease-in-out infinite alternate;
        }
        .win-crown .icon-svg { width: 64px; height: 52px; }

        .win-ribbon {
            position: relative;
            padding: 3px 0 5px;
        }

        .win-title {
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-weight: 400;
            font-size: 30px;
            line-height: 1.1;
            letter-spacing: 2px;
            background: linear-gradient(180deg, #fffbe0 10%, var(--gold-1) 35%, var(--gold-2) 65%, #d99a10 90%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            filter: drop-shadow(0 2px 0 #7a4a08) drop-shadow(0 0 10px rgba(255, 214, 90, .5));
        }

        .win-amount {
            margin-top: 10px;
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-size: 44px;
            line-height: 1;
            color: #7dff8a;
            text-shadow: 0 0 22px rgba(125, 255, 138, .6), 0 4px 0 #0d4a16;
            font-variant-numeric: tabular-nums;
        }
        .win-amount.is-landed { animation: win-amount-land .45s cubic-bezier(.2, 1.6, .4, 1), win-amount-glow 1.2s ease-in-out .45s infinite alternate; }

        .win-bet {
            display: inline-block;
            margin-top: 8px;
            padding: 3px 12px;
            border-radius: 999px;
            border: 1px solid rgba(245, 200, 66, .35);
            background: rgba(0, 0, 0, .3);
            font-size: 12px;
            font-weight: 600;
            color: #e9cf9a;
        }

        .win-dice {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 10px;
            padding: 8px 0;
            border-radius: 12px;
            background: rgba(0, 0, 0, .28);
            box-shadow: inset 0 2px 6px rgba(0, 0, 0, .5);
        }
        .win-dice .face {
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            border-radius: 9px;
            background: linear-gradient(180deg, #fff 0%, #f1ebde 100%);
            box-shadow: inset 0 -3px 0 #d8d0c0, 0 3px 6px rgba(0, 0, 0, .5);
            animation: win-die-drop .5s cubic-bezier(.2, 1.5, .4, 1) calc(.35s + var(--i, 0) * .12s) both;
        }
        .win-dice .face.is-yours {
            box-shadow: inset 0 -3px 0 #d8d0c0, 0 0 0 3px #7dff8a, 0 0 16px #7dff8a;
            animation:
                win-die-drop .5s cubic-bezier(.2, 1.5, .4, 1) calc(.35s + var(--i, 0) * .12s) both,
                win-die-glow 1s ease-in-out 1s infinite alternate;
        }
        .win-dice .suit { font-size: 24px; text-shadow: none; }
        .win-dice .suit-black { color: #111; }
        .win-dice .icon-svg { width: 26px; height: 26px; }

        .win-bets { list-style: none; display: flex; flex-direction: column; gap: 6px; margin-top: 10px; text-align: left; }
        .win-bets li {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 5px;
            border-radius: 12px;
            border: 1px solid rgba(125, 255, 138, .55);
            background: linear-gradient(90deg, rgba(40, 150, 60, .45) 0%, rgba(20, 80, 30, .3) 100%);
            box-shadow: 0 0 14px rgba(125, 255, 138, .18);
            animation: win-row-in .4s ease-out calc(.6s + var(--i, 0) * .12s) both;
        }
        .win-bets li.is-lost {
            border-color: rgba(255, 107, 107, .35);
            background: rgba(90, 10, 10, .45);
            box-shadow: none;
        }
        .win-bets li.is-lost .win-bet-symbol { filter: grayscale(.7); opacity: .7; }
        .win-bets .win-bet-symbol {
            display: grid;
            place-items: center;
            flex: none;
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #fff;
            box-shadow: inset 0 -2px 0 #d8d0c0;
        }
        .win-bets .suit { font-size: 19px; text-shadow: none; }
        .win-bets .suit-black { color: #111; }
        .win-bets .icon-svg { width: 21px; height: 21px; }
        .win-bets .win-bet-name { flex: 1; min-width: 0; font-size: 13px; font-weight: 800; color: #fff; }
        .win-bets .win-bet-name small { display: block; font-size: 11px; font-weight: 600; color: #e9cf9a; }
        .win-bets .win-bet-result {
            padding: 4px 10px;
            border-radius: 999px;
            background: linear-gradient(180deg, #7dff8a 0%, #2fbf4a 100%);
            box-shadow: 0 2px 0 #13661f;
            font-size: 12px;
            font-weight: 800;
            color: #063d10;
            white-space: nowrap;
        }
        .win-bets li.is-lost .win-bet-result { background: linear-gradient(180deg, #ff8a8a 0%, #d63030 100%); box-shadow: 0 2px 0 #6e1010; color: #fff; }

        .win-overall {
            display: inline-block;
            margin-top: 10px;
            padding: 4px 12px;
            border-radius: 999px;
            background: rgba(0, 0, 0, .3);
            font-size: 13px;
            font-weight: 800;
            color: #e9cf9a;
            animation: win-row-in .4s ease-out .9s both;
        }
        .win-overall.is-profit { color: #7dff8a; box-shadow: inset 0 0 0 1px rgba(125, 255, 138, .45); }
        .win-overall.is-loss { color: #ff8a8a; box-shadow: inset 0 0 0 1px rgba(255, 107, 107, .4); }

        .win-ok {
            position: relative;
            display: block;
            width: 100%;
            margin-top: 13px;
            padding: 10px 0;
            border: 0;
            border-radius: 13px;
            overflow: hidden;
            background: linear-gradient(180deg, var(--gold-1) 0%, var(--gold-2) 45%, #d99a10 100%);
            box-shadow: 0 5px 0 #8a5a06, 0 8px 18px rgba(0, 0, 0, .45), 0 0 20px rgba(255, 214, 90, .35);
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-size: 21px;
            letter-spacing: 2px;
            color: #4a1a00;
            cursor: pointer;
        }
        .win-ok::after {
            content: '';
            position: absolute;
            top: 0;
            left: -60%;
            width: 40%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .7), transparent);
            transform: skewX(-20deg);
            animation: win-shine 2.4s ease-in-out 1.2s infinite;
        }
        .win-ok:active { transform: translateY(4px); box-shadow: 0 1px 0 #8a5a06; }
        .win-ok:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }

        .win-note { margin-top: 8px; font-size: 11px; color: #c9a35a; }

        .win-spark {
            position: absolute;
            top: 46%;
            left: 50%;
            width: 9px;
            height: 9px;
            border-radius: 2px;
            background: var(--spark-color);
            opacity: 0;
            pointer-events: none;
            animation: win-spark 1.2s ease-out .2s forwards;
        }
        .win-spark:nth-of-type(3n) { border-radius: 50%; }
        .win-spark:nth-of-type(3n + 1) { width: 5px; height: 12px; }

        @keyframes win-fade { from { opacity: 0; } }
        @keyframes win-twinkle {
            0%, 100% { opacity: 0; transform: scale(.2) rotate(0deg); }
            50% { opacity: 1; transform: scale(1) rotate(90deg); }
        }
        @keyframes win-rays-spin { to { transform: rotate(360deg); } }
        @keyframes win-pop-in { from { transform: scale(.4) rotate(-6deg); opacity: 0; } }
        @keyframes win-shine { 0% { left: -60%; } 45%, 100% { left: 130%; } }
        @keyframes win-crown-bob { from { transform: translateY(0) rotate(-4deg); } to { transform: translateY(-6px) rotate(4deg); } }
        @keyframes win-amount-land { 0% { transform: scale(1); } 40% { transform: scale(1.28); } 100% { transform: scale(1); } }
        @keyframes win-amount-glow { to { text-shadow: 0 0 34px rgba(125, 255, 138, .9), 0 4px 0 #0d4a16; } }
        @keyframes win-die-drop { from { transform: translateY(-26px) scale(.6); opacity: 0; } }
        @keyframes win-die-glow { to { box-shadow: inset 0 -3px 0 #d8d0c0, 0 0 0 3px #7dff8a, 0 0 26px #7dff8a; } }
        @keyframes win-row-in { from { transform: translateX(-18px); opacity: 0; } }
        @keyframes win-spark {
            0% { opacity: 1; transform: translate(-50%, -50%) rotate(0) translateY(0); }
            100% { opacity: 0; transform: translate(-50%, -50%) rotate(var(--spark-angle)) translateY(-200px) rotate(260deg); }
        }

        /* Short phones: tighten the card so it fits without scrolling. */
        @media (max-height: 680px) {
            .win-card { margin-top: 26px; padding: 26px 12px 10px; }
            .win-crown { top: -38px; }
            .win-title { font-size: 26px; }
            .win-amount { margin-top: 8px; font-size: 36px; }
            .win-bet { margin-top: 6px; }
            .win-dice { margin-top: 8px; padding: 6px 0; }
            .win-dice .face { width: 32px; height: 32px; }
            .win-bets { gap: 5px; margin-top: 8px; }
            .win-bets li { padding: 4px; }
            .win-overall { margin-top: 8px; }
            .win-ok { margin-top: 10px; padding: 8px 0; font-size: 18px; }
            .win-note { margin-top: 6px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .win-pop, .win-card, .win-amount, .win-amount.is-landed, .win-crown, .win-rays, .win-dice .face, .win-dice .face.is-yours,
            .win-bets li, .win-overall, .win-shine::after, .win-ok::after { animation: none; }
            .win-star { animation: none; opacity: .8; }
            .win-spark { display: none; }
        }

        /* Bet popup (slides up from the bottom) */
        .bet-dialog {
            width: min(460px, 100%);
            max-width: 100%;
            max-height: 100dvh;
            margin: auto auto 0;
            padding: 0;
            border: 0;
            background: transparent;
            color: #fff;
            overflow: visible;
        }

        .bet-dialog::backdrop { background: rgba(10, 0, 0, .72); backdrop-filter: blur(3px); }

        .bet-sheet {
            position: relative;
            padding: 22px 18px 20px;
            border-radius: 22px 22px 0 0;
            border: 2px solid var(--gold-2);
            border-bottom: 0;
            background:
                radial-gradient(ellipse 80% 50% at 50% 0%, #7a1a14 0%, transparent 70%),
                linear-gradient(180deg, #4a0a0b 0%, #2b0506 60%, #1a0203 100%);
            max-height: 100dvh;
            overflow-y: auto;
            overscroll-behavior: contain;
            box-shadow: 0 -12px 40px rgba(0, 0, 0, .6), inset 0 0 0 3px #3a0608, inset 0 0 0 4px rgba(245, 200, 66, .3);
            animation: sheet-up .3s cubic-bezier(.2, .9, .3, 1.08);
        }

        @keyframes sheet-up { from { transform: translateY(100%); } }

        /*
         * Sits above the title: the title's filter makes it a layer of its own that would otherwise
         * cover the lower half of the button and swallow taps. The ::before widens the tap area.
         */
        .sheet-close {
            position: absolute;
            z-index: 3;
            top: 10px;
            right: 10px;
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            padding: 0;
            border-radius: 50%;
            border: 1.5px solid var(--gold-3);
            background: rgba(0, 0, 0, .35);
            color: var(--gold-1);
            font: inherit;
            font-size: 24px;
            line-height: 1;
            cursor: pointer;
            touch-action: manipulation;
            -webkit-tap-highlight-color: transparent;
        }
        .sheet-close::before { content: ''; position: absolute; inset: -8px; border-radius: 50%; }
        .sheet-close:active { transform: scale(.92); background: rgba(0, 0, 0, .55); }

        .sheet-title {
            text-align: center;
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-weight: 400;
            font-size: 28px;
            background: linear-gradient(180deg, var(--gold-1) 10%, var(--gold-2) 50%, #c9860f 90%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            filter: drop-shadow(0 2px 0 #5a2a00);
        }

        .sheet-meta { margin-top: 2px; text-align: center; font-size: 12.5px; color: #e9cf9a; }
        .sheet-meta b { color: #ffe14d; font-variant-numeric: tabular-nums; }

        .sheet-label {
            display: block;
            margin: 16px 2px 8px;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
            color: var(--gold-2);
        }

        .sheet-symbols { display: grid; grid-template-columns: repeat(6, 1fr); gap: 7px; }

        .sheet-symbol {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
            padding: 7px 2px 6px;
            border-radius: 9px;
            border: 1.5px solid var(--gold-3);
            background: linear-gradient(180deg, #4a0a0c, #210304);
            color: #fff;
            font-family: inherit;
            font-weight: 600;
            font-size: 10.5px;
            cursor: pointer;
            transition: transform .15s, box-shadow .15s;
        }

        .sheet-symbol .icon { height: 24px; display: flex; align-items: center; }
        .sheet-symbol .suit { font-size: 24px; }
        .sheet-symbol .icon-svg { width: 24px; height: 24px; }
        .sheet-symbol:hover { transform: translateY(-2px); }

        .sheet-symbol[aria-pressed="true"] {
            border-color: var(--gold-1);
            background: linear-gradient(180deg, #7a1a10, #3a0608);
            box-shadow: 0 0 14px rgba(255, 220, 80, .7);
        }

        .amount-field {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px;
            border-radius: 14px;
            border: 2px solid var(--gold-3);
            background: linear-gradient(180deg, #1a0405, #000);
            box-shadow: inset 0 3px 8px rgba(0, 0, 0, .6);
        }

        .amount-field:focus-within { border-color: var(--gold-1); box-shadow: inset 0 3px 8px rgba(0, 0, 0, .6), 0 0 0 3px rgba(245, 200, 66, .2); }
        .amount-field .step-btn { width: 44px; height: 40px; flex: none; }

        .amount-input-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 26px;
            font-weight: 800;
            color: #ffe14d;
        }

        .amount-input-wrap input {
            width: 100%;
            min-width: 0;
            border: 0;
            outline: none;
            background: transparent;
            color: #fff;
            font: inherit;
            text-align: center;
            font-variant-numeric: tabular-nums;
            -moz-appearance: textfield;
        }

        .amount-input-wrap input::-webkit-outer-spin-button,
        .amount-input-wrap input::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }

        .chips { display: flex; justify-content: center; gap: 14px; margin-top: 14px; }

        .sheet-error { min-height: 20px; margin-top: 14px; text-align: center; font-size: 13px; font-weight: 800; color: #ff8a8a; }

        .sheet-actions { display: grid; grid-template-columns: 1fr 2fr; gap: 10px; margin-top: 6px; }

        .sheet-cancel {
            border-radius: 12px;
            border: 2px solid var(--gold-3);
            background: linear-gradient(180deg, #2a0405, #000);
            color: var(--gold-1);
            font-family: inherit;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
        }

        .place-bet.sheet-confirm { width: 100%; margin: 0; font-size: 19px; }

        .sheet-symbol:focus-visible,
        .chip:focus-visible,
        .step-btn:focus-visible,
        .sheet-close:focus-visible,
        .sheet-cancel:focus-visible,
        .place-bet:focus-visible { outline: 3px solid var(--gold-1); outline-offset: 2px; }

        .chip {
            position: relative;
            width: 72px;
            height: 44px;
            border: none;
            border-radius: 50%;
            cursor: pointer;
            font-family: inherit;
            font-weight: 800;
            font-size: 14px;
            color: #fff;
            text-shadow: 0 1px 2px rgba(0, 0, 0, .7);
            background:
                radial-gradient(ellipse 58% 52% at 50% 50%, var(--chip) 0 70%, transparent 71%),
                repeating-conic-gradient(from 0deg, #fff 0 12deg, var(--chip) 12deg 36deg);
            box-shadow: 0 5px 0 var(--chip-dark), 0 8px 10px rgba(0, 0, 0, .5);
            transition: transform .15s;
        }

        .chip::after {
            content: '';
            position: absolute;
            inset: 7px 10px;
            border-radius: 50%;
            border: 2px dashed rgba(255, 255, 255, .55);
        }

        .chip span { position: relative; z-index: 1; }
        .chip:hover { transform: translateY(-3px); }
        .chip:active { transform: translateY(1px); }

        .chip-purple { --chip: #8a2be2; --chip-dark: #4b137d; }
        .chip-orange { --chip: #f08a00; --chip-dark: #8a4c00; }
        .chip-blue { --chip: #1e5fe0; --chip-dark: #0f337d; }
        .chip-red { --chip: #e0262f; --chip-dark: #7d0f15; }

        .step-btn {
            width: 34px;
            height: 28px;
            border-radius: 7px;
            border: none;
            cursor: pointer;
            font-size: 22px;
            font-weight: 800;
            line-height: 1;
            color: #3a0608;
            background: linear-gradient(180deg, var(--gold-1), var(--gold-2) 50%, var(--gold-3));
        }

        .place-bet {
            position: relative;
            z-index: 4;
            display: block;
            width: calc(100% - 60px);
            margin: 0 auto;
            padding: 7px 0;
            border-radius: 12px;
            border: 2px solid #fff3a6;
            cursor: pointer;
            font-family: inherit;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: .5px;
            color: #3a0608;
            background: linear-gradient(180deg, #fff3a6 0%, #f5c842 45%, #d99a10 55%, #f5c842 100%);
            box-shadow: 0 5px 0 #8a5a06, 0 8px 16px rgba(0, 0, 0, .5);
            transition: transform .1s, filter .2s;
        }

        .place-bet:active { transform: translateY(3px); box-shadow: 0 2px 0 #8a5a06; }
        .place-bet:disabled { filter: grayscale(.7) brightness(.7); cursor: not-allowed; }

        /* Results history popup */
        .history-list { list-style: none; display: grid; gap: 8px; margin-top: 14px; }
        .history-list li {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border-radius: 12px;
            border: 1px solid rgba(245, 200, 66, .25);
            background: rgba(0, 0, 0, .35);
            font-size: 13px;
            color: #e9cf9a;
        }
        .history-list li:first-child { border-color: var(--gold-2); box-shadow: 0 0 12px rgba(245, 200, 66, .25); }
        .history-list .round { flex: 1; font-weight: 800; color: #fff; }
        .history-list .round small { display: block; font-size: 10.5px; font-weight: 600; color: #c9a35a; }
        .history-list .faces { display: flex; gap: 5px; }
        .history-list .face {
            display: grid;
            place-items: center;
            width: 32px;
            height: 32px;
            border-radius: 7px;
            background: #fff;
            box-shadow: inset 0 -3px 0 #d8d0c0, 0 2px 4px rgba(0, 0, 0, .4);
        }
        .history-list .suit { font-size: 21px; text-shadow: none; }
        .history-list .suit-black { color: #111; }
        .history-list .icon-svg { width: 22px; height: 22px; }
        .history-list .empty { justify-content: center; color: #c9a35a; }
        .sheet-actions.is-single { grid-template-columns: 1fr; margin-top: 16px; }
        .sheet-actions.is-single .sheet-cancel { padding: 10px 0; }

        /* Medium-height phones (and taller phones with the browser bars showing): slightly shorter tiles. */
        @media (max-height: 820px) {
            .tile { --tile-h: clamp(68px, 11.5vh, 100px); }
            .dice-area.has-3d-dice { min-height: 104px; margin-bottom: 36px; }
        }

        /* Shorter screens: drop the crown and shrink the title so the whole game still fits. */
        @media (max-height: 760px) {
            .header .crown { display: none; }
            .title { --title-size: 25px; --title-line: 26px; }
            .demo-banner { font-size: 9.5px; }
            .header .timer { margin-top: 2px; }
            .board { gap: 8px; }
            .tile { --tile-h: clamp(64px, 11vh, 92px); --tile-pot-h: 20px; --tile-pad-b: 5px; font-size: 13px; }
            .tile .pot { font-size: 12px; }
            .dice-area.has-3d-dice { min-height: 92px; margin-bottom: 34px; }
        }

        @media (max-height: 680px) {
            .stage { padding-top: 8px; }
            .topbar { margin-top: 2px; }
            .title { --title-size: 22px; --title-line: 18px; }
            .timer { font-size: 13px; padding: 2px 4px 2px 10px; }
            .live-button { width: 46px; height: 46px; }
            .live-button .live-count { font-size: 15px; }
            .tile { --tile-h: 62px; --tile-pot-h: 17px; --tile-label-h: 14px; --tile-gap: 1px; --tile-pad-b: 3px; font-size: 12px; }
            .tile .pot { font-size: 11px; }
            .round-badge { margin-top: 4px; font-size: 10.5px; }
            .dice-area.has-3d-dice { min-height: 80px; margin-bottom: 30px; }
            .place-bet { font-size: 19px; padding: 5px 0; }
            .message { margin-top: 4px; min-height: 18px; font-size: 12px; }
            .demo-banner { font-size: 9px; line-height: 1.25; padding: 3px 6px; }
        }

        /* Short and narrow (small phones, folded foldables): the disclaimer wraps to more lines, so give it room. */
        @media (max-height: 680px) and (max-width: 340px) {
            .dice-area.has-3d-dice { min-height: 64px; margin-bottom: 24px; }
            .round-badge { margin-top: 3px; }
            .place-bet { font-size: 17px; padding: 4px 0; }
            .message { margin-top: 3px; min-height: 16px; }
            .demo-banner { margin-top: 2px; }
        }

        @media (max-height: 560px) {
            .valance { height: 10px; background-size: 40px 10px; }
            .header .timer { margin-top: 0; }
            .board { gap: 6px; margin-top: 6px; }
            .tile { --tile-h: 58px; }
            .round-badge { margin-top: 3px; }
            .dice-area.has-3d-dice { min-height: 68px; margin-bottom: 24px; }
            .place-bet { font-size: 17px; padding: 4px 0; }
            .message { margin-top: 3px; min-height: 16px; }
            .demo-banner { margin-top: 2px; }
            .sheet-label { margin: 10px 2px 6px; }
            .bet-sheet { padding: 16px 14px 14px; }
            .chips { margin-top: 10px; }
            .sheet-error { margin-top: 8px; }
        }

        @media (max-width: 400px) {
            .board { margin: 8px 22px 0; gap: 9px; }
            .history-button { right: 22px; padding: 4px 10px; font-size: 11.5px; }
            .live-button { width: 50px; height: 50px; }
            .die { width: 74px; height: 74px; }
            .die .suit { font-size: 48px; }
            .die .icon-svg { width: 50px; height: 50px; }
            .dice-row { gap: 14px; }
            .chips { gap: 8px; }
            .chip { width: 64px; height: 40px; font-size: 13px; }
            .sheet-symbols { grid-template-columns: repeat(3, 1fr); }
            .demo-banner { margin: 4px 6px 0; }
        }

        /* Narrow phones: compact top bar, tiles and chips so nothing overflows sideways. */
        @media (max-width: 360px) {
            .stage { padding-left: 10px; padding-right: 10px; }
            .curtain { width: 56px; }
            .pillar { width: 22px; }
            .pillar.left { left: 8px; }
            .pillar.right { right: 8px; }
            .topbar { gap: 6px; }
            .topbar-player { gap: 5px; }
            .player-chip { padding-right: 9px; gap: 5px; }
            .player-avatar { width: 26px; height: 26px; font-size: 14px; }
            .player-name { max-width: 64px; font-size: 13.5px; }
            .balance { padding: 3px 7px 3px 5px; font-size: 11.5px; }
            .balance svg { width: 14px; height: 14px; }
            .topbar-actions { gap: 5px; }
            .wagering-strip { padding: 2px 6px; }
            .wagering-strip b { font-size: 11.5px; }
            .topbar-link { padding: 4px 9px; }
            .menu-button { width: 30px; height: 30px; }
            .board { margin: 8px 20px 0; gap: 7px; }
            .tile { font-size: 12.5px; letter-spacing: 0; }
            .tile .pot { font-size: 11.5px; }
            .tile .bet-badge { font-size: 9px; padding: 1px 4px; }
            .history-button { right: 20px; }
            .place-bet { width: calc(100% - 40px); font-size: 19px; }
            .chips { gap: 6px; }
            .chip { width: 56px; height: 36px; font-size: 12px; }
            .chip::after { inset: 6px 8px; }
            .bet-sheet { padding-left: 12px; padding-right: 12px; }
            .sheet-title { font-size: 24px; }
            .amount-input-wrap { font-size: 22px; }
            .symbol-stat .value { font-size: 20px; }
            .history-list li { gap: 6px; padding: 7px 8px; }
            .history-list .face { width: 28px; height: 28px; }
            .history-list .suit { font-size: 18px; }
            .history-list .icon-svg { width: 19px; height: 19px; }
            .win-title { font-size: 26px; }
            .win-amount { font-size: 38px; }
            .win-card { padding-left: 12px; padding-right: 12px; }
        }

        /* Very narrow phones (folded foldables, 320px and below): the player chip keeps only its avatar. */
        @media (max-width: 320px) {
            .player-text { display: none; }
            .player-chip { padding-right: 3px; }
            .live-button { width: 44px; height: 44px; }
            .live-button .live-label { font-size: 7.5px; }
            .live-button .live-count { font-size: 14px; }
            .timer { gap: 5px; font-size: 12.5px; padding-left: 8px; }
            .timer .time { min-width: 54px; padding: 1px 6px; }
            .board { margin: 8px 16px 0; gap: 6px; }
            .tile { font-size: 11.5px; border-radius: 12px; }
            .history-button { right: 16px; font-size: 11px; }
            .chip { width: 50px; height: 34px; font-size: 11.5px; }
            .sheet-actions { grid-template-columns: 1fr 1.6fr; }
            .place-bet.sheet-confirm { font-size: 17px; }
            .win-dice { gap: 6px; }
            .win-dice .face { width: 32px; height: 32px; }
        }
    </style>
</head>
<body>
    <main class="stage">
        <div class="valance"></div>
        <div class="curtain left"></div>
        <div class="curtain right"></div>
        <div class="pillar left"></div>
        <div class="pillar right"></div>

        <div class="content">
            <div class="topbar">
                <div class="topbar-player">
                    <span class="player-chip">
                        <span class="player-avatar" aria-hidden="true">{{ $playerInitial }}</span>
                        <span class="player-text">
                            <small>{{ auth()->check() ? 'Welcome' : 'Hello' }}</small>
                            <span class="player-name" title="{{ $playerName }}">{{ $playerName }}</span>
                        </span>
                    </span>
                    @auth
                        <a class="balance" href="{{ route('wallet') }}" aria-label="Wallet balance, add money">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $walletIconPath !!}</svg>
                            <span>₹<span id="balance">{{ number_format(auth()->user()->balance) }}</span></span>
                            <span class="balance-add" aria-hidden="true">+</span>
                        </a>
                    @else
                        <span class="balance">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $walletIconPath !!}</svg>
                            <span>₹<span id="balance">0</span></span>
                        </span>
                    @endauth
                </div>
                <div class="topbar-actions">
                    @auth
                        <a class="wagering-strip" id="wageringStrip" href="{{ route('wallet') }}" aria-label="Wagering left, bet to unlock withdraw" @unless (auth()->user()->hasPendingWagering()) hidden @endunless>
                            <small>Wager</small>
                            <b>₹<span id="wageringRemaining">{{ number_format(auth()->user()->wagering_remaining) }}</span></b>
                        </a>
                    @endauth
                    @guest
                        <a class="topbar-link" href="{{ route('login') }}">Login</a>
                    @endguest
                    <button type="button" class="menu-button" id="menuButton" aria-haspopup="dialog" aria-controls="menuDialog" aria-label="Open menu">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6.5 H20 M4 12 H20 M4 17.5 H20"/></svg>
                    </button>
                </div>
            </div>

            <header class="header">
                <button type="button" class="live-button" id="liveButton" aria-haspopup="dialog" aria-controls="leaderboardDialog" aria-label="Live leaderboard">
                    <span class="live-label"><span class="live-dot"></span>LIVE</span>
                    <span class="live-count" id="liveCount">0</span>
                </button>
                <span class="crown">{!! $crownSvg !!}</span>
                <h1 class="title"><span class="title-text"><span class="title-name">jhindimindi</span><span class="title-tld">.com</span></span></h1>
                <div class="timer" id="timer">
                    <span id="timerLabel">Next Result in:</span>
                    <span class="time" id="time">00:00</span>
                </div>
            </header>

            <section class="board" id="board">
                @foreach ($symbols as $symbol)
                    <button type="button" class="tile" data-symbol="{{ $symbol['key'] }}" style="--tile-index: {{ $loop->index }}" aria-haspopup="dialog" aria-controls="symbolDialog">
                        <span class="pot is-empty" data-pot>₹0</span>
                        <span class="icon">{!! $symbol['icon'] !!}</span>
                        <span class="tile-label">{{ $symbol['label'] }}</span>
                    </button>
                @endforeach
            </section>

            <p class="round-badge">Round #<span id="round">–</span></p>

            <section class="dice-area" data-dice-3d data-dice-faces='@json(array_column($symbols, 'key'))'>
                <button type="button" class="history-button" id="historyButton" aria-haspopup="dialog" aria-controls="historyDialog">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3.5 12 A8.5 8.5 0 1 0 6 6"/><path d="M3 3.5 V7.5 H7"/><path d="M12 7.5 V12 L15 14"/></svg>
                    History
                </button>
                <div class="platform"></div>
                <canvas class="dice-canvas" data-dice-canvas aria-label="Rolling dice"></canvas>
                <div class="dice-row">
                    <div class="die" data-die></div>
                    <div class="die" data-die></div>
                    <div class="die" data-die></div>
                </div>
            </section>

            <section class="play-controls">
                <button type="button" class="place-bet" id="placeBet" aria-haspopup="dialog" aria-controls="betDialog">PLACE BET</button>

                {{-- <p class="message" id="message" role="status" aria-live="polite">Tap a symbol to see who bet on it</p> --}}

                <p class="demo-banner" role="note">
                    <b>Educational demo project.</b> No real money is involved: adding money and withdrawals are simulated and never pay out.
                    Bot players are simulated and are included in the player counts, totals and name lists.
                    Results are not guaranteed to be random: the admin can decide the dice of any round.
                </p>
            </section>
        </div>
    </main>

    <x-bottom-nav />

    <dialog class="menu-dialog" id="menuDialog" aria-label="Menu">
        <div class="menu-overlay" data-close-menu></div>
        <div class="menu-panel">
            <div class="menu-head">
                <span class="menu-avatar" aria-hidden="true">{{ $playerInitial }}</span>
                <span class="menu-who">
                    @auth
                        <b>{{ auth()->user()->name }}</b>
                        <small>Balance ₹<span data-menu-balance>{{ number_format(auth()->user()->balance) }}</span> · demo coins</small>
                    @else
                        <b>Guest</b>
                        <small>Login to play and keep your coins</small>
                    @endauth
                </span>
                <button type="button" class="menu-close" data-close-menu aria-label="Close menu">&times;</button>
            </div>

            <nav class="menu-list" aria-label="Main menu">
                @foreach ($menuItems as $menuItem)
                    @isset($menuItem['opens'])
                        <button type="button" class="menu-item" data-menu-opens="{{ $menuItem['opens'] }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $menuItem['icon'] !!}</svg>
                            <span>{{ $menuItem['label'] }}</span>
                        </button>
                    @else
                        <a class="menu-item" href="{{ $menuItem['href'] }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $menuItem['icon'] !!}</svg>
                            <span>{{ $menuItem['label'] }}</span>
                        </a>
                    @endisset
                @endforeach

                @auth
                    @can('access-admin')
                        <a class="menu-item is-admin" href="{{ route('admin.dashboard') }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 L19.5 6 V11.5 C19.5 16 16.3 19.6 12 21 C7.7 19.6 4.5 16 4.5 11.5 V6 Z"/><path d="M9 12 L11.2 14.2 L15.2 10"/></svg>
                            <span>Admin Panel</span>
                        </a>
                    @endcan
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="menu-item is-logout">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 3H5.5A2.5 2.5 0 0 0 3 5.5v13A2.5 2.5 0 0 0 5.5 21H10"/><path d="m16 16.5 4.5-4.5L16 7.5M20.5 12H9"/></svg>
                            <span>Logout</span>
                        </button>
                    </form>
                @endauth
            </nav>

            <p class="menu-note"><b>Educational demo.</b> No real money is involved.</p>
        </div>
    </dialog>

    <div class="win-pop" id="winPop" role="alertdialog" aria-modal="true" aria-labelledby="winTitle" aria-describedby="winAmount" hidden>
        <div class="win-rays" aria-hidden="true"></div>
        <div class="win-card">
            <span class="win-shine" aria-hidden="true"></span>
            @foreach ([[4, 3, 10, 0, 1.6], [90, 4, 12, .6, 1.9], [11, 25, 11, .3, 1.7], [82, 23, 13, 1, 2.1], [21, 36, 8, 1.3, 1.5], [74, 35, 9, .2, 1.8], [2, 47, 8, .9, 2], [93, 50, 9, .4, 1.6], [3, 72, 10, 1.5, 1.9], [93, 76, 8, .7, 1.7], [7, 92, 11, .1, 2.2], [88, 93, 10, 1.2, 1.8], [49, 96, 8, .5, 1.6], [35, 15, 7, 1.7, 1.4]] as [$starX, $starY, $starSize, $starDelay, $starTime])
                <span class="win-star" aria-hidden="true" style="--star-x: {{ $starX }}%; --star-y: {{ $starY }}%; --star-size: {{ $starSize }}px; --star-delay: {{ $starDelay }}s; --star-time: {{ $starTime }}s"></span>
            @endforeach
            <span class="win-crown" aria-hidden="true">{!! $crownSvg !!}</span>
            <div class="win-ribbon"><p class="win-title" id="winTitle">YOU WON!</p></div>
            <p class="win-amount" id="winAmount">₹0</p>
            <p class="win-bet" id="winBet"></p>
            <div class="win-dice" id="winDice"></div>
            <ul class="win-bets" id="winBets"></ul>
            <p class="win-overall" id="winOverall"></p>
            <button type="button" class="win-ok" id="winOk">COLLECT</button>
            <p class="win-note">Demo coins</p>
            @foreach (range(0, 17) as $sparkIndex)
                <span class="win-spark" style="--spark-color: {{ ['#ffe14d', '#7dff8a', '#ff5a5f', '#5ab0ff', '#fff3a6', '#ff9f43'][$sparkIndex % 6] }}; --spark-angle: {{ $sparkIndex * 20 }}deg"></span>
            @endforeach
        </div>
    </div>

    <dialog class="bet-dialog" id="betDialog" aria-labelledby="betDialogTitle">
        <form class="bet-sheet" id="betForm" novalidate>
            <button type="button" class="sheet-close" data-close-bet aria-label="Close">&times;</button>

            <h2 class="sheet-title" id="betDialogTitle">Place Your Bet</h2>
            <p class="sheet-meta">Balance ₹<b id="sheetBalance">0</b> · Bets close in <b id="sheetTime">00:00</b> · Max {{ config('game.max_bets_per_round') }} bets per round</p>

            <span class="sheet-label" id="sheetSymbolsLabel">Choose a symbol</span>
            <div class="sheet-symbols" role="group" aria-labelledby="sheetSymbolsLabel">
                @foreach ($symbols as $symbol)
                    <button type="button" class="sheet-symbol" data-sheet-symbol="{{ $symbol['key'] }}" aria-pressed="false">
                        <span class="icon">{!! $symbol['icon'] !!}</span>
                        <span>{{ $symbol['label'] }}</span>
                    </button>
                @endforeach
            </div>

            <label class="sheet-label" for="betAmount">Bet amount</label>
            <div class="amount-field">
                <button type="button" class="step-btn" data-amount-step="-10" aria-label="Decrease by ₹10">&minus;</button>
                <span class="amount-input-wrap">₹<input id="betAmount" type="number" inputmode="numeric" min="10" step="1" value="10" autocomplete="off"></span>
                <button type="button" class="step-btn" data-amount-step="10" aria-label="Increase by ₹10">+</button>
            </div>

            <div class="chips">
                @foreach ($chips as $chip)
                    <button type="button" class="chip chip-{{ $chip['color'] }}" data-add-amount="{{ $chip['value'] }}" aria-label="Add ₹{{ $chip['value'] }}">
                        <span>+₹{{ $chip['value'] }}</span>
                    </button>
                @endforeach
            </div>

            <p class="sheet-error" id="sheetError" role="alert"></p>

            <div class="sheet-actions">
                <button type="button" class="sheet-cancel" data-close-bet>Cancel</button>
                <button type="submit" class="place-bet sheet-confirm">CONFIRM BET</button>
            </div>
        </form>
    </dialog>

    <dialog class="bet-dialog" id="symbolDialog" aria-labelledby="symbolDialogTitle">
        <div class="bet-sheet">
            <button type="button" class="sheet-close" data-close-symbol aria-label="Close">&times;</button>

            <h2 class="sheet-title" id="symbolDialogTitle">Symbol</h2>
            <div class="symbol-info-icon" id="symbolDialogIcon"></div>
            <p class="sheet-meta">Live for round #<b id="symbolDialogRound">–</b></p>

            <div class="symbol-stats">
                <div class="symbol-stat">
                    <span class="value" id="symbolDialogPlayers">0</span>
                    <span class="label">players bet here</span>
                </div>
                <div class="symbol-stat">
                    <span class="value">₹<span id="symbolDialogAmount">0</span></span>
                    <span class="label">total bet here</span>
                </div>
            </div>

            <p class="symbol-info-note" id="symbolDialogNote"></p>

            <div class="bettors">
                <div class="bettors-head"><span>Player</span><span>Bet</span></div>
                <ol class="bettor-list" id="symbolDialogBettors" aria-label="Players who bet on this symbol">
                    <li><span class="empty">Loading...</span></li>
                </ol>
            </div>

            <div class="sheet-actions">
                <button type="button" class="sheet-cancel" data-close-symbol>Close</button>
                <button type="button" class="place-bet sheet-confirm" id="symbolDialogBet">BET ON IT</button>
            </div>
        </div>
    </dialog>

    <dialog class="bet-dialog" id="leaderboardDialog" aria-labelledby="leaderboardDialogTitle">
        <div class="bet-sheet">
            <button type="button" class="sheet-close" data-close-leaderboard aria-label="Close">&times;</button>

            <h2 class="sheet-title" id="leaderboardDialogTitle">Live Leaderboard</h2>
            <p class="sheet-meta">Round #<b id="leaderboardRound">–</b> · biggest bets this round</p>
            <p class="live-summary"><span class="live-dot"></span><span><span id="leaderboardCount">0</span> playing now</span></p>

            <div class="bettors">
                <div class="bettors-head"><span>Player · Symbol</span><span>Total bet</span></div>
                <ol class="bettor-list leaderboard-list" id="leaderboardList" aria-label="Players in this round">
                    <li><span class="empty">Loading...</span></li>
                </ol>
            </div>
            <p class="symbol-info-note">Includes real players and simulated bot players.</p>

            <div class="sheet-actions is-single">
                <button type="button" class="sheet-cancel" data-close-leaderboard>Close</button>
            </div>
        </div>
    </dialog>

    <dialog class="bet-dialog" id="historyDialog" aria-labelledby="historyDialogTitle">
        <div class="bet-sheet">
            <button type="button" class="sheet-close" data-close-history aria-label="Close">&times;</button>

            <h2 class="sheet-title" id="historyDialogTitle">Result History</h2>
            <p class="sheet-meta">Latest results, newest first</p>

            <ol class="history-list" id="historyList" aria-label="Latest results">
                <li class="empty">No results yet</li>
            </ol>

            <div class="sheet-actions is-single">
                <button type="button" class="sheet-cancel" data-close-history>Close</button>
            </div>
        </div>
    </dialog>

    <script>
        (() => {
            const SYMBOLS = @json(collect($symbols)->keyBy('key'));
            const SYMBOL_KEYS = Object.keys(SYMBOLS);
            const CONFIG = @json($gameConfig);
            const POLL_MS = 1000;
            const FRAME_MS = 200;
            /** Shortest hop, used when the page opens after the dice already landed. */
            const MIN_HOP_MS = 300;
            /** A beep plays on each of the last this-many seconds of the round timer. */
            const COUNTDOWN_BEEPS = 5;
            const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').content;

            /*
             * The server owns the game: it decides the round timing, rolls the dice and pays out.
             * This script polls GET /game/state every second and only draws what the server says.
             */
            const state = {
                clockOffsetMs: 0,
                snapshot: null,
                balance: {{ auth()->user()?->balance ?? 0 }},
                wageringRemaining: {{ auth()->user()?->wagering_remaining ?? 0 }},
                selectedSymbol: null,
                infoSymbol: null,
                amount: 10,
                idleRoundId: null,
                thrownRoundId: null,
                announcedRoundId: null,
                beepedRoundId: null,
                lastPhase: null,
                historyKey: '',
                bettorsKey: '',
                leaderboardKey: '',
                isPolling: false,
                isLoadingBettors: false,
                isLoadingLeaderboard: false,
                isSubmitting: false,
            };

            const el = {
                balance: document.getElementById('balance'),
                wageringStrip: document.getElementById('wageringStrip'),
                wageringRemaining: document.getElementById('wageringRemaining'),
                round: document.getElementById('round'),
                timer: document.getElementById('timer'),
                timerLabel: document.getElementById('timerLabel'),
                time: document.getElementById('time'),
                tiles: document.querySelectorAll('.tile'),
                dice: document.querySelectorAll('[data-die]'),
                message: document.getElementById('message'),
                placeBet: document.getElementById('placeBet'),
                liveButton: document.getElementById('liveButton'),
                liveCount: document.getElementById('liveCount'),
                leaderboardDialog: document.getElementById('leaderboardDialog'),
                leaderboardRound: document.getElementById('leaderboardRound'),
                leaderboardCount: document.getElementById('leaderboardCount'),
                leaderboardList: document.getElementById('leaderboardList'),
                historyButton: document.getElementById('historyButton'),
                historyDialog: document.getElementById('historyDialog'),
                historyList: document.getElementById('historyList'),
                betDialog: document.getElementById('betDialog'),
                betForm: document.getElementById('betForm'),
                betAmount: document.getElementById('betAmount'),
                betConfirm: document.querySelector('#betForm .sheet-confirm'),
                sheetSymbols: document.querySelectorAll('[data-sheet-symbol]'),
                sheetBalance: document.getElementById('sheetBalance'),
                sheetTime: document.getElementById('sheetTime'),
                sheetError: document.getElementById('sheetError'),
                symbolDialog: document.getElementById('symbolDialog'),
                symbolDialogTitle: document.getElementById('symbolDialogTitle'),
                symbolDialogIcon: document.getElementById('symbolDialogIcon'),
                symbolDialogRound: document.getElementById('symbolDialogRound'),
                symbolDialogPlayers: document.getElementById('symbolDialogPlayers'),
                symbolDialogAmount: document.getElementById('symbolDialogAmount'),
                symbolDialogNote: document.getElementById('symbolDialogNote'),
                symbolDialogBet: document.getElementById('symbolDialogBet'),
                symbolDialogBettors: document.getElementById('symbolDialogBettors'),
                winPop: document.getElementById('winPop'),
                winBets: document.getElementById('winBets'),
                winOverall: document.getElementById('winOverall'),
                winAmount: document.getElementById('winAmount'),
                winBet: document.getElementById('winBet'),
                winDice: document.getElementById('winDice'),
                winOk: document.getElementById('winOk'),
            };

            const formatRupees = (value) => Number(value).toLocaleString('en-IN');

            const randomSymbol = () => SYMBOL_KEYS[Math.floor(Math.random() * SYMBOL_KEYS.length)];

            const serverNow = () => Date.now() + state.clockOffsetMs;

            /* The message line is optional: without it on the page there is nothing to update. */
            const setMessage = (text, type = '') => {
                if (! el.message) {
                    return;
                }

                el.message.textContent = text;
                el.message.className = 'message ' + type;
            };

            /* ---------- Reading the snapshot ---------- */

            /**
             * betting: bets accepted · locked: last seconds, no bets · result: countdown hit 0, dice on screen
             */
            const currentPhase = () => {
                const round = state.snapshot?.round;
                if (!round) {
                    return 'loading';
                }

                const now = serverNow();
                if (now < round.betting_closes_at) {
                    return 'betting';
                }

                return now < round.result_at ? 'locked' : 'result';
            };

            const myBets = () => state.snapshot?.player?.bets ?? [];

            const myStakeOn = (symbol) => myBets()
                .filter((bet) => bet.symbol === symbol)
                .reduce((sum, bet) => sum + bet.amount, 0);

            const hasBetsLeft = () => myBets().length < CONFIG.maxBetsPerRound;

            const canBet = () => currentPhase() === 'betting' && hasBetsLeft();

            const secondsUntil = (timestampMs) => Math.max(0, Math.ceil((timestampMs - serverNow()) / 1000));

            const formatClock = (totalSeconds) => `${String(Math.floor(totalSeconds / 60)).padStart(2, '0')}:${String(totalSeconds % 60).padStart(2, '0')}`;

            /* ---------- Drawing ---------- */

            const renderDice = (faces) => {
                el.dice.forEach((die, index) => { die.innerHTML = SYMBOLS[faces[index]].icon; });
            };

            const renderPot = (tile) => {
                const pot = tile.querySelector('[data-pot]');
                const amount = state.snapshot?.totals?.[tile.dataset.symbol]?.amount ?? 0;
                const text = `₹${formatRupees(amount)}`;
                if (pot.textContent === text) {
                    return;
                }

                pot.textContent = text;
                pot.classList.toggle('is-empty', amount === 0);
                if (amount > 0) {
                    pot.classList.remove('bump');
                    void pot.offsetWidth;
                    pot.classList.add('bump');
                }
            };

            const renderTiles = () => {
                el.tiles.forEach((tile) => {
                    renderPot(tile);

                    const stake = myStakeOn(tile.dataset.symbol);
                    let badge = tile.querySelector('.bet-badge');

                    if (stake === 0) {
                        badge?.remove();
                        return;
                    }
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'bet-badge';
                        tile.append(badge);
                    }
                    badge.textContent = `You ₹${formatRupees(stake)}`;
                });
            };

            const renderHistory = () => {
                const history = state.snapshot?.history ?? [];
                const historyKey = JSON.stringify(history);
                if (historyKey === state.historyKey) {
                    return;
                }

                state.historyKey = historyKey;
                if (history.length === 0) {
                    el.historyList.innerHTML = '<li class="empty">No results yet</li>';
                    return;
                }

                el.historyList.innerHTML = history
                    .map(({ round_id: roundId, dice }, index) => `<li>
                        <span class="round">Round #${Number(roundId)}<small>${dice.map((face) => SYMBOLS[face].label).join(' · ')}</small></span>
                        <span class="faces">${dice.map((face) => `<span class="face">${SYMBOLS[face].icon}</span>`).join('')}</span>
                    </li>`)
                    .join('');
            };

            const renderBetSheet = () => {
                el.sheetBalance.textContent = formatRupees(state.balance);
                el.sheetTime.textContent = formatClock(state.snapshot ? secondsUntil(state.snapshot.round.betting_closes_at) : 0);
                el.sheetSymbols.forEach((button) => {
                    button.setAttribute('aria-pressed', String(button.dataset.sheetSymbol === state.selectedSymbol));
                });
                el.betConfirm.disabled = state.isSubmitting;
            };

            const renderSymbolDialog = () => {
                const symbol = state.infoSymbol;
                if (!symbol || !el.symbolDialog.open) {
                    return;
                }

                const totals = state.snapshot?.totals?.[symbol] ?? { players: 0, amount: 0 };
                const myStake = myStakeOn(symbol);
                const phase = currentPhase();

                el.symbolDialogRound.textContent = state.snapshot?.round.id ?? '–';
                el.symbolDialogPlayers.textContent = formatRupees(totals.players);
                el.symbolDialogAmount.textContent = formatRupees(totals.amount);

                if (phase !== 'betting') {
                    el.symbolDialogNote.textContent = 'Bets are closed for this round';
                } else if (myStake > 0) {
                    el.symbolDialogNote.textContent = `Your bet here: ₹${formatRupees(myStake)}`;
                } else if (CONFIG.isSignedIn && !hasBetsLeft()) {
                    el.symbolDialogNote.textContent = `You already placed ${CONFIG.maxBetsPerRound} bets this round`;
                } else {
                    el.symbolDialogNote.textContent = '';
                }

                el.symbolDialogBet.disabled = CONFIG.isSignedIn && !canBet();
                el.symbolDialogBet.textContent = CONFIG.isSignedIn ? `BET ON ${SYMBOLS[symbol].label.toUpperCase()}` : 'REGISTER TO BET';
            };

            /* ---------- Countdown beeps (5, 4, 3, 2, 1) ---------- */

            /** Browsers only allow sound after the player touches the page, so audio starts on the first tap or key press. */
            let countdownAudio = null;
            const unlockCountdownAudio = () => {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (!AudioContextClass) {
                    return;
                }

                try {
                    countdownAudio ??= new AudioContextClass();
                    if (countdownAudio.state === 'suspended') {
                        countdownAudio.resume();
                    }
                } catch (error) {
                    countdownAudio = null;
                }
            };
            /* Firefox only lets audio start on click, pointerup, touchend or keydown; Chrome also accepts pointerdown. */
            ['pointerdown', 'pointerup', 'click', 'touchend', 'keydown'].forEach((type) => document.addEventListener(type, unlockCountdownAudio, { capture: true, passive: true }));

            /** A race-start beep: short and low for 5 to 2, long and high for 1. */
            const playCountdownBeep = (atSeconds, isLast) => {
                const oscillator = countdownAudio.createOscillator();
                const volume = countdownAudio.createGain();
                const lengthSeconds = isLast ? 0.75 : 0.25;

                oscillator.type = 'square';
                oscillator.frequency.value = isLast ? 880 : 440;
                volume.gain.setValueAtTime(0.0001, atSeconds);
                volume.gain.exponentialRampToValueAtTime(0.06, atSeconds + 0.002);
                volume.gain.exponentialRampToValueAtTime(0.0001, atSeconds + lengthSeconds);
                oscillator.connect(volume).connect(countdownAudio.destination);
                oscillator.start(atSeconds);
                oscillator.stop(atSeconds + lengthSeconds + 0.02);
            };

            /**
             * Once per round, just before the timer shows 5, queue a beep for each second still to come.
             * They run on the audio clock, so each beep lands exactly when its number appears.
             */
            const scheduleCountdownBeeps = (round) => {
                if (!countdownAudio || countdownAudio.state !== 'running' || document.hidden || state.beepedRoundId === round.id) {
                    return;
                }

                const msLeft = round.result_at - serverNow();
                if (msLeft <= 0 || msLeft > (COUNTDOWN_BEEPS + 1) * 1000) {
                    return;
                }

                state.beepedRoundId = round.id;
                for (let secondsLeft = COUNTDOWN_BEEPS; secondsLeft >= 1; secondsLeft--) {
                    const delayMs = msLeft - secondsLeft * 1000;
                    if (delayMs < -150) {
                        continue;
                    }
                    playCountdownBeep(countdownAudio.currentTime + Math.max(0, delayMs) / 1000, secondsLeft === 1);
                }
            };

            const render = () => {
                el.balance.textContent = formatRupees(state.balance);
                if (el.wageringStrip) {
                    el.wageringStrip.hidden = state.wageringRemaining <= 0;
                    el.wageringRemaining.textContent = formatRupees(state.wageringRemaining);
                }

                const livePlayers = state.snapshot?.live_players ?? 0;
                el.liveCount.textContent = formatRupees(livePlayers);
                el.liveButton.setAttribute('aria-label', `Live leaderboard: ${livePlayers} playing now`);

                const phase = currentPhase();
                if (phase !== 'loading') {
                    const round = state.snapshot.round;
                    el.round.textContent = round.id;
                    el.time.textContent = formatClock(secondsUntil(round.result_at));
                    el.timerLabel.textContent = { betting: 'Next Result in:', locked: 'Bets closed:', result: 'Result!' }[phase];
                    el.timer.classList.toggle('urgent', phase === 'locked');
                    scheduleCountdownBeeps(round);
                }

                if (state.lastPhase === 'betting' && phase === 'locked') {
                    closeDialog(el.betDialog);
                    setMessage('Bets closed! Rolling the dice...');
                }
                state.lastPhase = phase;

                el.placeBet.disabled = CONFIG.isSignedIn && !canBet();
                renderTiles();
                renderBetSheet();
                renderSymbolDialog();
                renderHistory();
            };

            /* ---------- Round lifecycle ---------- */

            const startNewRound = (round) => {
                state.idleRoundId = round.id;
                el.tiles.forEach((tile) => tile.classList.remove('winner'));

                if (!round.dice) {
                    document.dispatchEvent(new CustomEvent('jhindi-mindi:dice-idle'));
                    setMessage('New round! Tap a symbol to see who bet on it');
                }
            };

            /**
             * The server rolls a moment before the countdown ends so every screen already has the faces.
             * At exactly 00 the dice hop up a little, drop back onto the table and show the result.
             */
            const throwDice = (round) => {
                state.thrownRoundId = round.id;

                const hopStartsInMs = Math.max(0, round.result_at - serverNow());
                const hopEndsAt = round.result_at + CONFIG.hopMs;

                setTimeout(() => {
                    closeDialog(el.betDialog);

                    const hopMs = Math.max(MIN_HOP_MS, hopEndsAt - serverNow());
                    document.dispatchEvent(new CustomEvent('jhindi-mindi:dice-roll', { detail: { faces: round.dice, durationMs: hopMs } }));

                    el.dice.forEach((die) => die.classList.add('rolling'));
                    const shuffle = setInterval(() => renderDice([randomSymbol(), randomSymbol(), randomSymbol()]), 90);

                    setTimeout(() => {
                        clearInterval(shuffle);
                        el.dice.forEach((die) => die.classList.remove('rolling'));
                        renderDice(round.dice);
                        announceResult(round, hopMs);
                    }, hopMs);
                }, hopStartsInMs);
            };

            /*
             * The win popup opens this long after the dice start rolling, and stays until the player taps OK.
             * It opens only when at least one bet won. On top: what the player gets back (payouts include the
             * stake, so a winning ₹10 bet shows ₹20). Below: every bet as won or lost, and the overall result
             * (total paid back − total bet). All bets lost: no popup.
             */
            const WIN_POPUP_DELAY_MS = 2000;
            const WIN_COUNT_UP_MS = 900;
            const WIN_COUNT_UP_STARTS_MS = 300;
            let winPopupTimer = null;
            let winCountUpFrame = null;

            const hideWinPopup = () => {
                clearTimeout(winPopupTimer);
                cancelAnimationFrame(winCountUpFrame);
                el.winPop.hidden = true;
            };

            /* Counts the amount up from ₹0 once the card has popped in, then bumps it. */
            const countUpWinAmount = (amount) => {
                el.winAmount.classList.remove('is-landed');

                const land = () => {
                    el.winAmount.textContent = `₹${formatRupees(amount)}`;
                    el.winAmount.classList.add('is-landed');
                };

                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    land();

                    return;
                }

                const startsAt = performance.now() + WIN_COUNT_UP_STARTS_MS;
                el.winAmount.textContent = '₹0';

                const step = (now) => {
                    const progress = Math.min(1, Math.max(0, (now - startsAt) / WIN_COUNT_UP_MS));

                    if (progress === 1) {
                        land();

                        return;
                    }

                    el.winAmount.textContent = `₹${formatRupees(Math.round(amount * (1 - (1 - progress) ** 3)))}`;
                    winCountUpFrame = requestAnimationFrame(step);
                };

                cancelAnimationFrame(winCountUpFrame);
                winCountUpFrame = requestAnimationFrame(step);
            };

            const showWinPopup = (round, bets, totalWin, totalBet) => {
                const mySymbols = new Set(bets.filter((bet) => (bet.payout ?? 0) > 0).map((bet) => bet.symbol));
                const overall = totalWin - totalBet;

                countUpWinAmount(totalWin);
                el.winBet.textContent = `Your bet ₹${formatRupees(totalBet)}`;
                el.winOverall.className = `win-overall${overall > 0 ? ' is-profit' : (overall < 0 ? ' is-loss' : '')}`;
                el.winOverall.textContent = overall > 0
                    ? `Overall profit +₹${formatRupees(overall)}`
                    : (overall < 0 ? `Overall loss −₹${formatRupees(-overall)}` : 'Overall: no profit, no loss');
                el.winBets.innerHTML = bets
                    .map((bet, index) => {
                        const won = (bet.payout ?? 0) > 0;

                        return `<li class="${won ? 'is-won' : 'is-lost'}" style="--i: ${index}">`
                            + `<span class="win-bet-symbol">${SYMBOLS[bet.symbol].icon}</span>`
                            + `<span class="win-bet-name">${SYMBOLS[bet.symbol].label}<small>Bet ₹${formatRupees(bet.amount)}</small></span>`
                            + `<span class="win-bet-result">${won ? `✓ WON ₹${formatRupees(bet.payout)}` : '✕ LOST'}</span>`
                            + '</li>';
                    })
                    .join('');
                el.winDice.innerHTML = round.dice
                    .map((face, index) => `<span class="face${mySymbols.has(face) ? ' is-yours' : ''}" style="--i: ${index}">${SYMBOLS[face].icon}</span>`)
                    .join('');
                /* Going from hidden to shown restarts the entry animation and sparks for every win. */
                el.winPop.hidden = false;
                el.winOk.focus();
            };

            el.winOk.addEventListener('click', hideWinPopup);
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !el.winPop.hidden) {
                    hideWinPopup();
                }
            });

            /**
             * @param {number} rolledForMs how long the dice rolled before landing
             */
            const announceResult = (round, rolledForMs) => {
                state.announcedRoundId = round.id;
                el.tiles.forEach((tile) => tile.classList.toggle('winner', round.dice.includes(tile.dataset.symbol)));

                if (state.snapshot.player) {
                    state.balance = state.snapshot.player.balance;
                }

                const names = round.dice.map((face) => SYMBOLS[face].label).join(' · ');
                const bets = state.snapshot.round.id === round.id ? myBets() : [];
                const totalBet = bets.reduce((sum, bet) => sum + bet.amount, 0);
                const totalWin = bets.reduce((sum, bet) => sum + (bet.payout ?? 0), 0);

                if (totalBet === 0) {
                    setMessage(`Result: ${names}`);
                } else if (totalWin > 0) {
                    const overall = totalWin - totalBet;

                    if (overall > 0) {
                        setMessage(`You won ₹${formatRupees(totalWin)}! (${names})`, 'win');
                    } else if (overall < 0) {
                        setMessage(`Overall loss ₹${formatRupees(-overall)}. (${names})`, 'lose');
                    } else {
                        setMessage(`No profit, no loss. (${names})`);
                    }

                    clearTimeout(winPopupTimer);
                    winPopupTimer = setTimeout(
                        () => showWinPopup(round, bets, totalWin, totalBet),
                        Math.max(0, WIN_POPUP_DELAY_MS - rolledForMs),
                    );
                } else {
                    setMessage(`You lost ₹${formatRupees(totalBet)}. (${names})`, 'lose');
                }

                render();
            };

            /**
             * Hold the balance still from bets-closed until the dice land, so winnings don't show early.
             */
            const isBalanceOnHold = () => {
                const round = state.snapshot.round;

                return serverNow() >= round.betting_closes_at && state.announcedRoundId !== round.id;
            };

            const applySnapshot = (snapshot) => {
                state.snapshot = snapshot;
                const round = snapshot.round;

                if (state.idleRoundId !== round.id) {
                    startNewRound(round);
                }
                if (snapshot.player && !isBalanceOnHold()) {
                    state.balance = snapshot.player.balance;
                }
                if (snapshot.player) {
                    state.wageringRemaining = snapshot.player.wagering_remaining;
                }
                if (round.dice && state.thrownRoundId !== round.id) {
                    throwDice(round);
                }

                render();
            };

            const poll = async () => {
                if (state.isPolling) {
                    return;
                }

                state.isPolling = true;
                try {
                    const sentAt = Date.now();
                    const response = await fetch(CONFIG.stateUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                    if (!response.ok) {
                        throw new Error(`State request failed with ${response.status}`);
                    }

                    const snapshot = await response.json();
                    state.clockOffsetMs = snapshot.server_time - (sentAt + Date.now()) / 2;
                    applySnapshot(snapshot);
                } catch (error) {
                    setMessage('Connection lost. Reconnecting...', 'lose');
                } finally {
                    state.isPolling = false;
                }
            };

            /* ---------- Player lists (who bet on a symbol, live leaderboard) ---------- */

            const textSpan = (className, text) => {
                const span = document.createElement('span');
                span.className = className;
                span.textContent = text;

                return span;
            };

            /**
             * One chip per bet: the symbol's icon and name, then the amount. The icon markup is this
             * page's own (SYMBOLS); symbols the page doesn't know are skipped.
             *
             * @param {{symbol: string, amount: number}[]} bets
             */
            const betChips = (bets) => {
                const chips = document.createElement('span');
                chips.className = 'bet-chips';

                bets.filter((bet) => SYMBOLS[bet.symbol]).forEach((bet) => {
                    const chip = document.createElement('span');
                    chip.className = 'bet-chip';
                    chip.dataset.symbol = bet.symbol;

                    const icon = document.createElement('span');
                    icon.className = 'bet-chip-icon';
                    icon.setAttribute('aria-hidden', 'true');
                    icon.innerHTML = SYMBOLS[bet.symbol].icon;

                    chip.append(icon, textSpan('bet-chip-label', SYMBOLS[bet.symbol].label), textSpan('bet-chip-amount', `₹${formatRupees(bet.amount)}`));
                    chips.append(chip);
                });

                return chips;
            };

            /**
             * Names come from other players, so the lists are built with textContent (never innerHTML).
             *
             * @param {HTMLElement} list
             * @param {{name: string, amount: number, is_you: boolean, bets?: {symbol: string, amount: number}[]}[]} players
             * @param {string} emptyText
             */
            const renderPlayerList = (list, players, emptyText) => {
                if (players.length === 0) {
                    const item = document.createElement('li');
                    item.append(textSpan('empty', emptyText));
                    list.replaceChildren(item);
                    return;
                }

                list.replaceChildren(...players.map((player, index) => {
                    const item = document.createElement('li');
                    item.classList.toggle('is-you', player.is_you);
                    item.append(
                        textSpan('rank', `${index + 1}.`),
                        textSpan('name', player.is_you ? `${player.name} (You)` : player.name),
                    );
                    item.append(textSpan('amount', `₹${formatRupees(player.amount)}`));

                    if (Array.isArray(player.bets)) {
                        item.append(betChips(player.bets));
                    }

                    return item;
                }));
            };

            const renderBettors = (bettors) => {
                const bettorsKey = JSON.stringify(bettors);
                if (bettorsKey === state.bettorsKey) {
                    return;
                }
                state.bettorsKey = bettorsKey;
                renderPlayerList(el.symbolDialogBettors, bettors, 'No bets on this symbol yet. Be the first!');
            };

            const renderLeaderboard = (leaderboard) => {
                el.leaderboardRound.textContent = leaderboard.round_id;
                el.leaderboardCount.textContent = formatRupees(leaderboard.players_count);

                const leaderboardKey = JSON.stringify(leaderboard.players);
                if (leaderboardKey === state.leaderboardKey) {
                    return;
                }
                state.leaderboardKey = leaderboardKey;
                renderPlayerList(el.leaderboardList, leaderboard.players, 'Nobody has bet this round yet. Be the first!');
            };

            const loadLeaderboard = async () => {
                if (!el.leaderboardDialog.open || state.isLoadingLeaderboard) {
                    return;
                }

                state.isLoadingLeaderboard = true;
                try {
                    const response = await fetch(CONFIG.leaderboardUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                    if (response.ok) {
                        renderLeaderboard(await response.json());
                    }
                } catch (error) {
                    /* The next poll tries again. */
                } finally {
                    state.isLoadingLeaderboard = false;
                }
            };

            const loadBettors = async () => {
                const symbol = state.infoSymbol;
                if (!symbol || !el.symbolDialog.open || state.isLoadingBettors) {
                    return;
                }

                state.isLoadingBettors = true;
                try {
                    const response = await fetch(CONFIG.bettorsUrl.replace('__SYMBOL__', encodeURIComponent(symbol)), {
                        headers: { Accept: 'application/json' },
                        cache: 'no-store',
                    });
                    if (response.ok && symbol === state.infoSymbol) {
                        renderBettors((await response.json()).bettors);
                    }
                } catch (error) {
                    /* The next poll tries again. */
                } finally {
                    state.isLoadingBettors = false;
                }
            };

            /* ---------- Dialogs ---------- */

            const closeDialog = (dialog) => {
                if (dialog.open) {
                    dialog.close();
                }
            };

            const openBetSheet = () => {
                if (!CONFIG.isSignedIn) {
                    window.location.href = CONFIG.registerUrl;
                    return;
                }
                if (!canBet()) {
                    return;
                }

                el.sheetError.textContent = '';
                el.betAmount.value = currentAmount() || '';
                render();
                el.betDialog.showModal();
            };

            el.tiles.forEach((tile) => tile.addEventListener('click', () => {
                state.infoSymbol = tile.dataset.symbol;
                el.symbolDialogTitle.textContent = SYMBOLS[state.infoSymbol].label;
                el.symbolDialogIcon.innerHTML = SYMBOLS[state.infoSymbol].icon;
                state.bettorsKey = '';
                el.symbolDialogBettors.innerHTML = '<li><span class="empty">Loading...</span></li>';
                el.symbolDialog.showModal();
                el.symbolDialogBettors.scrollTop = 0;
                render();
                loadBettors();
            }));

            el.symbolDialog.querySelectorAll('[data-close-symbol]').forEach((button) => {
                button.addEventListener('click', () => closeDialog(el.symbolDialog));
            });

            el.symbolDialog.addEventListener('click', (event) => {
                if (event.target === el.symbolDialog) {
                    closeDialog(el.symbolDialog);
                }
            });

            el.symbolDialogBet.addEventListener('click', () => {
                state.selectedSymbol = state.infoSymbol;
                closeDialog(el.symbolDialog);
                openBetSheet();
            });

            el.placeBet.addEventListener('click', openBetSheet);

            el.liveButton.addEventListener('click', () => {
                state.leaderboardKey = '';
                el.leaderboardList.innerHTML = '<li><span class="empty">Loading...</span></li>';
                el.leaderboardDialog.showModal();
                el.leaderboardList.scrollTop = 0;
                loadLeaderboard();
            });

            el.leaderboardDialog.querySelectorAll('[data-close-leaderboard]').forEach((button) => {
                button.addEventListener('click', () => closeDialog(el.leaderboardDialog));
            });

            el.leaderboardDialog.addEventListener('click', (event) => {
                if (event.target === el.leaderboardDialog) {
                    closeDialog(el.leaderboardDialog);
                }
            });

            el.historyButton.addEventListener('click', () => {
                renderHistory();
                el.historyDialog.showModal();
            });

            /* ---------- Side menu ---------- */

            const menuDialog = document.getElementById('menuDialog');
            const menuPanel = menuDialog.querySelector('.menu-panel');
            const MENU_SLIDE_MS = 320;
            let menuCloseTimer = null;

            const openMenu = () => {
                const menuBalance = menuDialog.querySelector('[data-menu-balance]');

                if (menuBalance) {
                    menuBalance.textContent = el.balance.textContent;
                }

                clearTimeout(menuCloseTimer);

                if (! menuDialog.open) {
                    menuDialog.showModal();
                    menuPanel.scrollTop = 0;
                }

                /* Wait one frame so the closed position is painted before sliding in. */
                requestAnimationFrame(() => requestAnimationFrame(() => menuDialog.classList.add('is-open')));
            };

            const closeMenu = ({ instantly = false } = {}) => {
                if (! menuDialog.open) {
                    return;
                }

                menuDialog.classList.remove('is-open');
                clearTimeout(menuCloseTimer);

                const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                menuCloseTimer = setTimeout(() => menuDialog.close(), instantly || reducedMotion ? 0 : MENU_SLIDE_MS);
            };

            document.getElementById('menuButton').addEventListener('click', openMenu);

            menuDialog.querySelectorAll('[data-close-menu]').forEach((closer) => {
                closer.addEventListener('click', () => closeMenu());
            });

            /* Escape: slide out instead of the browser's instant close. */
            menuDialog.addEventListener('cancel', (event) => {
                event.preventDefault();
                closeMenu();
            });

            menuDialog.addEventListener('close', () => menuDialog.classList.remove('is-open'));

            menuDialog.querySelectorAll('[data-menu-opens="historyDialog"]').forEach((button) => {
                button.addEventListener('click', () => {
                    closeMenu({ instantly: true });
                    el.historyButton.click();
                });
            });

            el.historyDialog.querySelectorAll('[data-close-history]').forEach((button) => {
                button.addEventListener('click', () => closeDialog(el.historyDialog));
            });

            el.historyDialog.addEventListener('click', (event) => {
                if (event.target === el.historyDialog) {
                    closeDialog(el.historyDialog);
                }
            });

            el.betDialog.querySelectorAll('[data-close-bet]').forEach((button) => {
                button.addEventListener('click', () => closeDialog(el.betDialog));
            });

            el.betDialog.addEventListener('click', (event) => {
                if (event.target === el.betDialog) {
                    closeDialog(el.betDialog);
                }
            });

            /* ---------- Bet popup ---------- */

            const currentAmount = () => (Number.isInteger(state.amount) && state.amount > 0 ? state.amount : 0);

            const setAmount = (amount) => {
                state.amount = Math.max(0, Math.floor(amount));
                el.betAmount.value = state.amount || '';
                el.sheetError.textContent = '';
                renderBetSheet();
            };

            el.sheetSymbols.forEach((button) => button.addEventListener('click', () => {
                state.selectedSymbol = button.dataset.sheetSymbol;
                el.sheetError.textContent = '';
                render();
            }));

            el.betAmount.addEventListener('input', () => {
                state.amount = el.betAmount.value === '' ? 0 : Number(el.betAmount.value);
                el.sheetError.textContent = '';
                renderBetSheet();
            });

            el.betDialog.querySelectorAll('[data-amount-step]').forEach((button) => button.addEventListener('click', () => {
                setAmount(Math.max(CONFIG.minBet, currentAmount() + Number(button.dataset.amountStep)));
            }));

            el.betDialog.querySelectorAll('[data-add-amount]').forEach((chip) => chip.addEventListener('click', () => {
                setAmount(currentAmount() + Number(chip.dataset.addAmount));
            }));

            /**
             * Returns why the bet in the popup can't be placed, or null when it can.
             * The server checks all of this again; this just gives instant feedback.
             */
            const betProblem = () => {
                if (currentPhase() !== 'betting') {
                    return 'Bets are closed for this round';
                }
                if (!hasBetsLeft()) {
                    return `You can place only ${CONFIG.maxBetsPerRound} bets per round`;
                }
                if (!state.selectedSymbol) {
                    return 'Choose a symbol to bet on';
                }
                if (!Number.isInteger(state.amount) || state.amount < CONFIG.minBet) {
                    return `Minimum bet is ₹${CONFIG.minBet} (whole rupees only)`;
                }
                if (state.amount > state.balance) {
                    return `Not enough balance (₹${formatRupees(state.balance)}). Add money from your wallet.`;
                }

                return null;
            };

            el.betForm.addEventListener('submit', async (event) => {
                event.preventDefault();

                const problem = betProblem();
                if (problem) {
                    el.sheetError.textContent = problem;
                    return;
                }

                state.isSubmitting = true;
                renderBetSheet();

                try {
                    const response = await fetch(CONFIG.betUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                        body: JSON.stringify({ symbol: state.selectedSymbol, amount: state.amount }),
                    });

                    if (response.status === 401) {
                        window.location.href = CONFIG.loginUrl;
                        return;
                    }
                    if (response.status === 419) {
                        window.location.reload();
                        return;
                    }

                    const body = await response.json();
                    if (!response.ok) {
                        el.sheetError.textContent = Object.values(body.errors ?? {})[0]?.[0] ?? body.message ?? 'Bet failed, please try again';
                        return;
                    }

                    state.balance = body.balance;
                    state.wageringRemaining = body.wagering_remaining;
                    setMessage(`Bet ₹${formatRupees(body.bet.amount)} on ${SYMBOLS[body.bet.symbol].label}`, 'win');
                    closeDialog(el.betDialog);
                    await poll();
                } catch (error) {
                    el.sheetError.textContent = 'Network error, please try again';
                } finally {
                    state.isSubmitting = false;
                    render();
                }
            });

            renderDice(['hukum', 'taj', 'flag']);
            render();
            poll();
            setInterval(poll, POLL_MS);
            setInterval(loadBettors, POLL_MS);
            setInterval(loadLeaderboard, POLL_MS);
            setInterval(render, FRAME_MS);
        })();
    </script>

    <x-money-added-dialog />
</body>
</html>
