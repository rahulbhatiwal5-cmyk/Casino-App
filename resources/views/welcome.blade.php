@php
    $crownSvg = '<svg viewBox="0 0 64 52" class="icon-svg"><defs><linearGradient id="crownGold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff3a6"/><stop offset=".45" stop-color="#f5c842"/><stop offset="1" stop-color="#b9780f"/></linearGradient></defs><path d="M6 16 L19 32 L32 8 L45 32 L58 16 L53 42 H11 Z" fill="url(#crownGold)" stroke="#8a5a06" stroke-width="2" stroke-linejoin="round"/><rect x="10" y="41" width="44" height="7" rx="2" fill="url(#crownGold)" stroke="#8a5a06" stroke-width="2"/><circle cx="6" cy="14" r="4" fill="#f5c842" stroke="#8a5a06" stroke-width="1.5"/><circle cx="32" cy="6" r="4" fill="#f5c842" stroke="#8a5a06" stroke-width="1.5"/><circle cx="58" cy="14" r="4" fill="#f5c842" stroke="#8a5a06" stroke-width="1.5"/><circle cx="32" cy="30" r="3.5" fill="#e0262f"/><circle cx="20" cy="36" r="2.5" fill="#2f7de0"/><circle cx="44" cy="36" r="2.5" fill="#2f7de0"/></svg>';
    $flagSvg = '<svg viewBox="0 0 52 52" class="icon-svg"><rect x="8" y="4" width="4" height="46" rx="2" fill="#7a4a1c"/><circle cx="10" cy="4" r="3.5" fill="#f5c842"/><path d="M12 7 C22 2 30 13 44 8 L44 28 C30 33 22 22 12 27 Z" fill="#e3262f" stroke="#9c1118" stroke-width="1.5" stroke-linejoin="round"/><path d="M12 7 C22 2 30 13 44 8 L44 13 C30 18 22 7 12 12 Z" fill="#ff5a5f" opacity=".6"/></svg>';

    $faceIcons = [
        'chidi' => '<span class="suit suit-black">&#9827;</span>',
        'taj' => $crownSvg,
        'lal-paan' => '<span class="suit suit-red">&#9829;</span>',
        'hukum' => '<span class="suit suit-black">&#9824;</span>',
        'flag' => $flagSvg,
        'eent' => '<span class="suit suit-red">&#9830;</span>',
    ];

    /** The three faces the flat fallback dice show when the browser has no WebGL. */
    $fallbackFaces = ['lal-paan', 'taj', 'hukum'];

    $steps = [
        'Each round, <b>3 dice</b> will roll.',
        '<b>Predict</b> the <b>symbol</b> you think will appear on the dice.',
        '<b>Place your bet</b> before the countdown ends.',
        'If your symbol lands on the dice, you <b>win '.config('game.payout_multipliers')[1].'x to '.max(config('game.payout_multipliers')).'x</b> your bet.',
    ];

    $laurelLeaves = [[14, 8, -30], [10, 16, -20], [8, 24, -5], [10, 32, 15], [16, 39, 35]];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Welcome · Jhindi Mindi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lilita+One&family=Poppins:wght@500;600;800&display=swap" rel="stylesheet">
    @vite('resources/js/jhindi-mindi/welcome-dice.js')
    <style>
        :root {
            --gold-1: #fff3a6;
            --gold-2: #f5c842;
            --gold-3: #b9780f;
            --gold-4: #8a5a06;
            --maroon: #3a0608;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            background: #120203;
            font-family: 'Poppins', system-ui, sans-serif;
            color: #fff;
        }

        .stage {
            position: relative;
            width: 100%;
            max-width: 460px;
            min-height: 100vh;
            overflow: hidden;
            padding: 22px 18px 26px;
            background:
                radial-gradient(ellipse 80% 40% at 50% 38%, #8c1d16 0%, transparent 70%),
                radial-gradient(ellipse at 50% 100%, #2a0405 0%, transparent 60%),
                linear-gradient(180deg, #5a0c0d 0%, #3a0608 55%, #1f0304 100%);
            box-shadow: inset 0 0 0 3px var(--gold-3), inset 0 0 0 6px #3a0608, inset 0 0 0 7px rgba(245, 200, 66, .45);
        }

        /* ---------- Curtains and lanterns ---------- */
        .curtain {
            position: absolute;
            top: 0;
            width: 92px;
            height: 210px;
            background:
                repeating-linear-gradient(90deg, rgba(0, 0, 0, .28) 0 6px, transparent 6px 16px),
                linear-gradient(180deg, #d1202b, #8e0d16);
            pointer-events: none;
        }
        .curtain.left { left: 0; border-bottom-right-radius: 100% 90%; transform-origin: top left; }
        .curtain.right { right: 0; border-bottom-left-radius: 100% 90%; transform-origin: top right; }
        .curtain::after {
            content: '';
            position: absolute;
            inset: 0 0 auto;
            height: 14px;
            background: linear-gradient(180deg, var(--gold-2), var(--gold-3));
        }

        .lantern {
            position: absolute;
            top: 0;
            width: 34px;
            transform-origin: top center;
            animation: lantern-swing 3.6s ease-in-out infinite alternate;
            filter: drop-shadow(0 0 14px rgba(255, 196, 70, .75));
        }
        .lantern.left { left: 22px; }
        .lantern.right { right: 22px; animation-delay: -1.8s; }

        /* ---------- Title ---------- */
        .header { position: relative; text-align: center; padding-top: 6px; }

        .crown {
            display: block;
            width: 92px;
            margin: 0 auto -4px;
            filter: drop-shadow(0 0 16px rgba(255, 210, 77, .7)) drop-shadow(0 4px 4px rgba(0, 0, 0, .5));
            animation: crown-glow 2.4s ease-in-out infinite alternate;
        }
        .crown .icon-svg { width: 92px; height: 75px; }

        .title-row { display: flex; align-items: center; justify-content: center; gap: 6px; }
        .laurel { width: 30px; height: 42px; flex: none; }
        .laurel.right { transform: scaleX(-1); }

        .title,
        .shine-text {
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-weight: 400;
            background: linear-gradient(100deg, #c9860f 0%, var(--gold-2) 25%, var(--gold-1) 45%, #fff 50%, var(--gold-1) 55%, var(--gold-2) 75%, #c9860f 100%);
            background-size: 250% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
            animation: text-shine 4s linear infinite;
        }

        .title {
            font-size: 44px;
            line-height: 1;
            letter-spacing: 1px;
            filter: drop-shadow(0 3px 0 #5a2a00) drop-shadow(0 0 10px rgba(255, 200, 60, .35));
        }

        .divider {
            width: 72%;
            height: 10px;
            margin: 12px auto 14px;
            background:
                radial-gradient(circle, var(--gold-1) 0 3px, transparent 4px) center / 12px 10px no-repeat,
                linear-gradient(90deg, transparent, var(--gold-2) 30%, var(--gold-2) 70%, transparent) center / 100% 2px no-repeat;
        }

        .welcome { font-size: 26px; font-weight: 800; color: #fff2d6; text-shadow: 0 2px 0 #4a0a0b; }
        .tagline { margin-top: 2px; font-size: 14px; color: #f1d9b0; }

        /* ---------- Dice show (resources/js/jhindi-mindi/welcome-dice.js) ---------- */
        .dice-area { position: relative; height: 200px; margin-top: 8px; }

        /* Flat dice, shown until the 3D dice are ready and kept when WebGL is unavailable. */
        .dice-row { position: absolute; inset: 22px 0 auto; display: flex; justify-content: center; gap: 18px; }
        .flat-die {
            display: grid;
            place-items: center;
            width: 64px;
            height: 64px;
            border-radius: 13px;
            background: linear-gradient(145deg, #ffffff 0%, #f2ede4 55%, #cfc7b8 100%);
            box-shadow: inset -5px -6px 10px rgba(0, 0, 0, .18), inset 3px 3px 6px rgba(255, 255, 255, .9), 0 10px 12px rgba(0, 0, 0, .55);
        }
        .flat-die .suit { font-size: 42px; line-height: 1; }
        .flat-die .suit-red { color: #e0262f; }
        .flat-die .suit-black { color: #111; }
        .flat-die .icon-svg { width: 44px; height: 44px; }

        /* The canvas reaches past the box so sparks and the orbit are never clipped; it never takes clicks. */
        .dice-canvas {
            position: absolute;
            top: -40px;
            left: -18px;
            width: calc(100% + 36px);
            height: calc(100% + 70px);
            display: none;
            pointer-events: none;
        }
        .dice-area.has-3d-dice { margin-bottom: 34px; }
        .dice-area.has-3d-dice .dice-canvas { display: block; }
        .dice-area.has-3d-dice .dice-row { display: none; }

        .dice-glow {
            position: absolute;
            left: 50%;
            top: 55%;
            width: 380px;
            height: 220px;
            transform: translate(-50%, -50%);
            background: radial-gradient(ellipse, rgba(255, 190, 70, .32), rgba(140, 29, 22, .25) 45%, transparent 72%);
            pointer-events: none;
            animation: glow-breathe 3s ease-in-out infinite alternate;
        }

        /* ---------- How to play ---------- */
        .how {
            position: relative;
            margin-top: 30px;
            padding: 34px 18px 18px;
            border-radius: 20px;
            border: 2px solid var(--gold-2);
            background: linear-gradient(180deg, rgba(122, 18, 18, .85), rgba(58, 6, 8, .9));
            box-shadow: inset 0 0 0 4px #3a0608, inset 0 0 0 5px rgba(245, 200, 66, .35), 0 10px 30px rgba(0, 0, 0, .45);
        }

        .how-title {
            position: absolute;
            top: 0;
            left: 50%;
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 22px;
            transform: translate(-50%, -50%);
            border-radius: 999px;
            border: 2px solid var(--gold-2);
            background: linear-gradient(180deg, #8c1d16, #4a0a0b);
            box-shadow: 0 4px 14px rgba(0, 0, 0, .5), 0 0 14px rgba(245, 200, 66, .35);
            white-space: nowrap;
            font-size: 20px;
        }
        .how-title svg { width: 24px; height: 24px; }

        .steps { display: flex; flex-direction: column; gap: 12px; list-style: none; }
        .steps li { display: flex; align-items: center; gap: 12px; font-size: 14.5px; line-height: 1.35; color: #fbe9d0; }
        .steps b { color: #ffe14d; font-weight: 600; }

        .step-number {
            display: grid;
            place-items: center;
            flex: none;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: radial-gradient(circle at 35% 30%, var(--gold-1), var(--gold-2) 50%, var(--gold-3));
            box-shadow: 0 2px 0 var(--gold-4), 0 0 10px rgba(245, 200, 66, .45);
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-size: 18px;
            color: #5a1a00;
        }

        /* ---------- Enter button ---------- */
        .enter {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
            margin-top: 28px;
            padding: 16px 0;
            overflow: hidden;
            border-radius: 999px;
            background: linear-gradient(180deg, var(--gold-1) 0%, var(--gold-2) 45%, #d99a10 100%);
            box-shadow: 0 5px 0 var(--gold-4), 0 0 0 3px #fff0a8 inset, 0 0 26px rgba(255, 200, 60, .55);
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-size: 30px;
            letter-spacing: 1px;
            color: #4a1a00;
            text-decoration: none;
            animation: enter-pulse 1.8s ease-in-out infinite alternate;
            transition: transform .1s;
        }
        .enter::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(110deg, transparent 30%, rgba(255, 255, 255, .75) 48%, transparent 62%);
            transform: translateX(-100%);
            animation: button-shine 2.8s ease-in-out infinite;
        }
        .enter:hover { filter: brightness(1.05); }
        .enter:active { transform: translateY(4px); box-shadow: 0 1px 0 var(--gold-4), 0 0 0 3px #fff0a8 inset; }
        .enter:focus-visible { outline: 3px solid #fff; outline-offset: 4px; }
        .enter svg { width: 26px; height: 26px; }

        .account { margin-top: 16px; text-align: center; font-size: 13.5px; color: #e9cf9a; }
        .account a { color: var(--gold-1); font-weight: 600; text-decoration: underline; text-underline-offset: 3px; }

        .demo-note {
            margin-top: 18px;
            padding: 8px 12px;
            border-radius: 10px;
            border: 1px dashed rgba(245, 200, 66, .5);
            background: rgba(0, 0, 0, .25);
            text-align: center;
            font-size: 11.5px;
            line-height: 1.45;
            color: #f1d9b0;
        }
        .demo-note b { color: #ffe14d; }

        /* ---------- Motion ---------- */
        @keyframes text-shine { to { background-position: -250% 0; } }
        @keyframes crown-glow { to { filter: drop-shadow(0 0 26px rgba(255, 220, 100, .95)) drop-shadow(0 4px 4px rgba(0, 0, 0, .5)); transform: translateY(-3px); } }
        @keyframes lantern-swing { from { transform: rotate(-5deg); } to { transform: rotate(5deg); } }
        @keyframes enter-pulse { to { box-shadow: 0 5px 0 var(--gold-4), 0 0 0 3px #fff0a8 inset, 0 0 40px rgba(255, 210, 80, .85); } }
        @keyframes glow-breathe { to { opacity: .6; transform: translate(-50%, -50%) scale(1.08); } }
        @keyframes button-shine { 0%, 40% { transform: translateX(-100%); } 100% { transform: translateX(100%); } }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; }
        }

        @media (max-width: 380px) {
            .title { font-size: 36px; }
            .welcome { font-size: 22px; }
            .enter { font-size: 26px; }
        }
    </style>
</head>
<body>
    <main class="stage">
        <div class="curtain left" aria-hidden="true"></div>
        <div class="curtain right" aria-hidden="true"></div>

        @foreach (['left', 'right'] as $side)
            <svg class="lantern {{ $side }}" viewBox="0 0 34 96" aria-hidden="true">
                <line x1="17" y1="0" x2="17" y2="34" stroke="#d99a10" stroke-width="1.5"/>
                <path d="M10 34 H24 L27 40 H7 Z" fill="#f5c842" stroke="#8a5a06"/>
                <rect x="7" y="40" width="20" height="34" rx="6" fill="#ffd36b" stroke="#b9780f" stroke-width="2"/>
                <rect x="11" y="44" width="12" height="26" rx="4" fill="#fff6c9"/>
                <path d="M7 74 H27 L23 81 H11 Z" fill="#f5c842" stroke="#8a5a06"/>
                <circle cx="17" cy="86" r="3" fill="#f5c842"/>
            </svg>
        @endforeach

        <header class="header">
            <span class="crown" aria-hidden="true">{!! $crownSvg !!}</span>
            <div class="title-row">
                @foreach (['left', 'right'] as $side)
                    @if ($side === 'right')
                        <h1 class="title">JHINDI MINDI</h1>
                    @endif
                    <svg class="laurel {{ $side }}" viewBox="0 0 34 46" aria-hidden="true">
                        <path d="M26 44 C10 36 6 20 14 4" stroke="#d99a10" stroke-width="2" fill="none"/>
                        @foreach ($laurelLeaves as [$leafX, $leafY, $leafAngle])
                            <ellipse cx="{{ $leafX }}" cy="{{ $leafY }}" rx="6" ry="3" fill="#f5c842" transform="rotate({{ $leafAngle }} {{ $leafX }} {{ $leafY }})"/>
                        @endforeach
                    </svg>
                @endforeach
            </div>
            <div class="divider" aria-hidden="true"></div>
            <p class="welcome">Welcome to Jhindi Mindi</p>
            <p class="tagline">A simple and exciting dice prediction game.</p>
        </header>

        <section class="dice-area" data-welcome-dice data-dice-faces='@json(array_keys($faceIcons))' aria-label="Three Jhindi Mindi dice">
            <div class="dice-glow"></div>
            <canvas class="dice-canvas" data-dice-canvas></canvas>
            <div class="dice-row">
                @foreach ($fallbackFaces as $face)
                    <span class="flat-die">{!! $faceIcons[$face] !!}</span>
                @endforeach
            </div>
        </section>

        <section class="how" aria-labelledby="howTitle">
            <h2 class="how-title" id="howTitle">
                <svg viewBox="0 0 24 24" fill="none" stroke="#f5c842" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 6 C9 4.5 6 4.5 3 5.5 V19 C6 18 9 18 12 19.5 C15 18 18 18 21 19 V5.5 C18 4.5 15 4.5 12 6 Z"/>
                    <path d="M12 6 V19.5 M6 9 H9 M6 12 H9 M15 9 H18 M15 12 H18"/>
                </svg>
                <span class="shine-text">HOW TO PLAY</span>
            </h2>
            <ol class="steps">
                @foreach ($steps as $step)
                    <li><span class="step-number">{{ $loop->iteration }}</span><span>{!! $step !!}</span></li>
                @endforeach
            </ol>
        </section>

        <a class="enter" href="{{ route('jhindi-mindi') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5 L19 12 L7 19.5 Z" fill="#4a1a00" stroke="#4a1a00" stroke-width="2" stroke-linejoin="round"/></svg>
            ENTER GAME
        </a>

        @guest
            <p class="account">New here? <a href="{{ route('register') }}">Register</a> · Already playing? <a href="{{ route('login') }}">Login</a></p>
        @endguest

        {{-- <p class="demo-note" role="note">
            <b>Educational demo project.</b> No real money is involved: withdrawals are simulated and never pay out. Bot players are simulated.
        </p> --}}
    </main>

</body>
</html>
