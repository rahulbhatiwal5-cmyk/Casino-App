@props([
    'title',
    'heading',
    'subtitle',
    'withBottomNav' => false,
])

@php
    $crownSvg = '<path d="M16 68 L6 30 L26 50 L34 20 L46 44 L60 8 L74 44 L86 20 L94 50 L114 30 L104 68 Z" fill="url(#authGold)" stroke="#7a4a08" stroke-width="2.2" stroke-linejoin="round"/>'
        .'<path d="M22 62 L16 42 L28 56 L36 32 L48 52 L60 22 L72 52 L84 32 L92 56 L104 42 L98 62 Z" fill="#fff6b8" opacity=".22"/>'
        .'<circle cx="6" cy="28" r="5" fill="url(#authGold)" stroke="#7a4a08" stroke-width="1.6"/>'
        .'<circle cx="34" cy="18" r="5" fill="url(#authGold)" stroke="#7a4a08" stroke-width="1.6"/>'
        .'<circle cx="60" cy="6" r="5.5" fill="url(#authGold)" stroke="#7a4a08" stroke-width="1.6"/>'
        .'<circle cx="86" cy="18" r="5" fill="url(#authGold)" stroke="#7a4a08" stroke-width="1.6"/>'
        .'<circle cx="114" cy="28" r="5" fill="url(#authGold)" stroke="#7a4a08" stroke-width="1.6"/>'
        .'<path d="M60 28 L70 42 L60 56 L50 42 Z" fill="url(#authRuby)" stroke="#5c0a0d" stroke-width="1.6" stroke-linejoin="round"/>'
        .'<path d="M60 31 L65 40 L57 40 Z" fill="#fff" opacity=".55"/>'
        .'<circle cx="34" cy="50" r="4" fill="url(#authRuby)" stroke="#5c0a0d" stroke-width="1.2"/>'
        .'<circle cx="86" cy="50" r="4" fill="url(#authRuby)" stroke="#5c0a0d" stroke-width="1.2"/>'
        .'<rect x="12" y="64" width="96" height="18" rx="5" fill="url(#authGold)" stroke="#7a4a08" stroke-width="2.2"/>'
        .'<path d="M60 66 L66 73 L60 80 L54 73 Z" fill="url(#authRuby)" stroke="#5c0a0d" stroke-width="1.2"/>'
        .'<circle cx="34" cy="73" r="4" fill="url(#authRuby)" stroke="#5c0a0d" stroke-width="1.2"/>'
        .'<circle cx="86" cy="73" r="4" fill="url(#authRuby)" stroke="#5c0a0d" stroke-width="1.2"/>'
        .'<circle cx="22" cy="73" r="2.4" fill="#fff6d6"/><circle cx="47" cy="73" r="2.4" fill="#fff6d6"/>'
        .'<circle cx="73" cy="73" r="2.4" fill="#fff6d6"/><circle cx="98" cy="73" r="2.4" fill="#fff6d6"/>';

    /**
     * Render one isometric die whose three visible faces each show a card suit.
     *
     * @param  array{top: string, left: string, right: string}  $faceSuits
     */
    $isometricDie = function (float $centerX, float $centerY, float $size, array $faceSuits): string {
        $halfWidth = $size * 0.866;
        $point = fn (float $offsetX, float $offsetY): string => round($centerX + $offsetX, 2).','.round($centerY + $offsetY, 2);
        $suitGlyphs = ['heart' => '&#9829;&#xFE0E;', 'diamond' => '&#9830;&#xFE0E;', 'club' => '&#9827;&#xFE0E;', 'spade' => '&#9824;&#xFE0E;'];
        $suitColors = ['heart' => '#d8192a', 'diamond' => '#d8192a', 'club' => '#1f1f27', 'spade' => '#1f1f27'];

        $outline = implode(' ', [$point(0, -$size), $point($halfWidth, -$size / 2), $point($halfWidth, $size / 2), $point(0, $size), $point(-$halfWidth, $size / 2), $point(-$halfWidth, -$size / 2)]);
        $faces = [
            'top' => ['points' => [$point(0, -$size), $point($halfWidth, -$size / 2), $point(0, 0), $point(-$halfWidth, -$size / 2)], 'matrix' => [0.866, 0.5, -0.866, 0.5, $centerX, $centerY - $size / 2]],
            'left' => ['points' => [$point(-$halfWidth, -$size / 2), $point(0, 0), $point(0, $size), $point(-$halfWidth, $size / 2)], 'matrix' => [0.866, 0.5, 0, 1, $centerX - $halfWidth / 2, $centerY + $size / 4]],
            'right' => ['points' => [$point(0, 0), $point($halfWidth, -$size / 2), $point($halfWidth, $size / 2), $point(0, $size)], 'matrix' => [0.866, -0.5, 0, 1, $centerX + $halfWidth / 2, $centerY + $size / 4]],
        ];

        $markup = '<ellipse cx="'.$centerX.'" cy="'.($centerY + $size * 0.98).'" rx="'.($halfWidth * 1.15).'" ry="'.($size * 0.2).'" fill="#000" opacity=".45"/>';
        $markup .= '<polygon points="'.$outline.'" fill="#e3cd9c" stroke="#e3cd9c" stroke-width="9" stroke-linejoin="round"/>';

        foreach ($faces as $faceName => $face) {
            $suit = $faceSuits[$faceName];
            $gradient = 'authDie'.ucfirst($faceName);
            $matrix = implode(',', array_map(fn (float $value): float => round($value, 3), $face['matrix']));

            $markup .= '<polygon points="'.implode(' ', $face['points']).'" fill="url(#'.$gradient.')" stroke="rgba(120,80,30,.18)" stroke-width="1" stroke-linejoin="round"/>';
            $markup .= '<g transform="matrix('.$matrix.')"><text x="0" y="0" text-anchor="middle" dominant-baseline="central" font-size="'.round($size * 0.95, 1).'" fill="'.$suitColors[$suit].'" font-family="\'Segoe UI Symbol\',\'DejaVu Sans\',sans-serif">'.$suitGlyphs[$suit].'</text></g>';
        }

        return $markup;
    };

    $laurelLeaves = [[17, 6, -55], [12, 13, -35], [9, 21, -15], [8, 29, 0], [9, 37, 18], [13, 44, 35], [19, 50, 50]];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#3d0607">
    <title>{{ $title }} · Jhindi Mindi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lilita+One&family=Poppins:wght@400;500;600;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --gold-1: #fff6b8;
            --gold-2: #f8c740;
            --gold-3: #c4810f;
            --gold-4: #7a4a08;
            --gold-line: #e9b23c;
            --cream: #f6e2b3;
            --text-soft: #fbeed6;
            --error: #ffb4a6;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        html { background: #120203; }

        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            justify-content: center;
            background: #120203;
            font-family: 'Poppins', system-ui, sans-serif;
            color: #fff;
            -webkit-tap-highlight-color: transparent;
        }

        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .svg-defs { position: absolute; width: 0; height: 0; overflow: hidden; }

        /* Stage */
        .stage {
            position: relative;
            isolation: isolate;
            width: 100%;
            max-width: 480px;
            min-height: 100vh;
            min-height: 100dvh;
            overflow: hidden;
            background:
                radial-gradient(ellipse 60% 22% at 50% 10%, rgba(255, 170, 60, .38), transparent 70%),
                radial-gradient(ellipse 85% 50% at 50% 45%, #8e1b13 0%, transparent 72%),
                linear-gradient(180deg, #5a0b0c 0%, #3d0607 55%, #240304 100%);
        }

        @media (min-width: 520px) {
            .stage { box-shadow: 0 0 80px rgba(245, 200, 66, .14); }
        }

        /* Keep the end of the page clear of the fixed bottom navigation. */
        .stage.has-bottom-nav { padding-bottom: calc(var(--bottom-nav-height, 62px) + env(safe-area-inset-bottom, 0px)); }

        /* Curtains */
        .drape-tail {
            position: absolute;
            top: 0;
            width: 9%;
            height: 60%;
            z-index: 0;
            background: repeating-linear-gradient(90deg, #4a0508 0 5px, #9c111a 9px, #d9252e 12px, #8e0f16 16px, #4a0508 20px);
            box-shadow: inset 0 -80px 60px rgba(0, 0, 0, .55);
        }

        .drape-tail.left { left: 0; }
        .drape-tail.right { right: 0; }

        .drape {
            position: absolute;
            top: 0;
            width: 30%;
            height: 17%;
            z-index: 1;
            border: 0 solid #c78d1d;
            box-shadow: 0 10px 20px rgba(0, 0, 0, .55);
        }

        .drape.left {
            left: 0;
            border-width: 0 3px 3px 0;
            border-bottom-right-radius: 100% 100%;
            background: repeating-linear-gradient(118deg, #4a0508 0 7px, #9c111a 13px, #e02a33 17px, #a3121b 22px, #4a0508 30px);
        }

        .drape.right {
            right: 0;
            border-width: 0 0 3px 3px;
            border-bottom-left-radius: 100% 100%;
            background: repeating-linear-gradient(62deg, #4a0508 0 7px, #9c111a 13px, #e02a33 17px, #a3121b 22px, #4a0508 30px);
        }

        /* Golden pillars */
        .pillar {
            position: absolute;
            top: 17%;
            height: 37%;
            width: 34px;
            z-index: 1;
            background: linear-gradient(90deg, #5a3504 0%, #c4810f 12%, #ffe58a 22%, #c4810f 32%, #8a5a0c 40%, #f8c740 52%, #fff3b0 60%, #c4810f 72%, #7a4a08 86%, #5a3504 100%);
            box-shadow: 0 0 22px rgba(0, 0, 0, .6);
        }

        .pillar.left { left: -4px; }
        .pillar.right { right: -4px; }

        .pillar::before,
        .pillar::after {
            content: '';
            position: absolute;
            left: -8px;
            right: -8px;
            border-radius: 6px;
            background: linear-gradient(180deg, #fff3b0, #f8c740 40%, #a86a0a);
            box-shadow: 0 3px 6px rgba(0, 0, 0, .45);
        }

        .pillar::before { top: -20px; height: 22px; border-radius: 10px 10px 4px 4px; }
        .pillar::after { bottom: -16px; height: 18px; }

        .pedestal {
            position: absolute;
            top: calc(54% + 16px);
            bottom: 18%;
            width: 46px;
            z-index: 1;
            background: linear-gradient(90deg, #3d0507, #9c111a 50%, #3d0507);
            border-top: 3px solid #c78d1d;
            box-shadow: inset 0 -40px 30px rgba(0, 0, 0, .5);
        }

        .pedestal.left { left: -10px; }
        .pedestal.right { right: -10px; }

        /* Carpet floor */
        .floor {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            height: 19%;
            min-height: 150px;
            z-index: 1;
            background:
                linear-gradient(180deg, rgba(0, 0, 0, .6) 0%, transparent 35%),
                repeating-linear-gradient(45deg, rgba(248, 199, 64, .16) 0 1.5px, transparent 1.5px 16px),
                repeating-linear-gradient(-45deg, rgba(248, 199, 64, .16) 0 1.5px, transparent 1.5px 16px),
                radial-gradient(ellipse 75% 90% at 50% 30%, #a3161c, #5e080c 75%);
            border-top: 1px solid rgba(248, 199, 64, .35);
        }

        .floor::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: 16px;
            height: 14px;
            border-block: 2px solid var(--gold-2);
            background: repeating-linear-gradient(90deg, var(--gold-2) 0 6px, transparent 6px 10px, var(--gold-3) 10px 14px, transparent 14px 20px);
            box-shadow: 0 0 12px rgba(248, 199, 64, .5);
            opacity: .75;
        }

        /* Content column */
        .content {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            min-height: 100dvh;
            padding-top: 12px;
        }

        .brand { text-align: center; }

        .brand-crown {
            display: block;
            width: 96px;
            margin: 0 auto -6px;
            filter: drop-shadow(0 4px 12px rgba(255, 190, 60, .6));
        }

        .title-row { display: flex; align-items: center; justify-content: center; gap: 2px; }
        .laurel { flex: none; width: 34px; height: 62px; margin-top: 4px; }
        .laurel.right { transform: scaleX(-1); }

        .gold-text {
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-weight: 400;
            background: linear-gradient(180deg, #fffbd6 0%, #ffe27a 35%, #f8b62a 62%, #c97a0c 100%);
            -webkit-background-clip: text;
            background-clip: text;
            color: transparent;
        }

        .title {
            padding: 0 6px;
            font-size: clamp(40px, 12vw, 58px);
            font-style: italic;
            line-height: 1.1;
            letter-spacing: .5px;
            filter: drop-shadow(0 2px 0 #6b2a00) drop-shadow(0 0 12px rgba(255, 180, 50, .55));
        }

        .suit-divider {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 76%;
            margin: 4px auto 0;
        }

        .suit-divider::before,
        .suit-divider::after {
            content: '';
            flex: 1;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold-2));
        }

        .suit-divider::after { background: linear-gradient(270deg, transparent, var(--gold-2)); }

        .suit-divider span {
            font-family: 'Segoe UI Symbol', 'DejaVu Sans', sans-serif;
            font-size: 24px;
            line-height: 1;
            text-shadow: 0 1px 2px rgba(0, 0, 0, .7);
        }

        .suit-gold { color: var(--gold-2); }
        .suit-red { color: #e3262f; }
        .suit-dark { color: #34343c; text-shadow: 0 0 1px rgba(255, 255, 255, .7), 0 1px 2px rgba(0, 0, 0, .6); }

        /* Card */
        .card {
            position: relative;
            margin: 46px 24px 0;
            padding: 50px 18px 24px;
            border: 2px solid #f3c34a;
            border-radius: 28px;
            background: linear-gradient(180deg, rgba(122, 14, 18, .95) 0%, rgba(84, 7, 11, .96) 55%, rgba(64, 5, 8, .97) 100%);
            box-shadow:
                0 0 0 1px rgba(255, 230, 150, .25),
                0 0 24px rgba(255, 180, 50, .55),
                inset 0 0 30px rgba(255, 170, 40, .18),
                0 20px 40px rgba(0, 0, 0, .55);
        }

        .ribbon {
            position: absolute;
            top: 0;
            left: 50%;
            display: flex;
            align-items: center;
            transform: translate(-50%, -56%);
            white-space: nowrap;
        }

        .ribbon-plate {
            padding: 6px 28px 9px;
            border: 3px solid #f3c34a;
            border-radius: 22px;
            background: linear-gradient(180deg, #7e0f13, #3e0507);
            box-shadow: 0 0 18px rgba(255, 180, 50, .6), inset 0 0 12px rgba(255, 180, 60, .25);
        }

        .ribbon-title {
            font-size: clamp(24px, 7.6vw, 32px);
            line-height: 1.2;
            filter: drop-shadow(0 2px 0 #4a1a00);
        }

        .ribbon-scroll { flex: none; width: 26px; height: 30px; margin: 0 -5px; color: #f3c34a; filter: drop-shadow(0 0 4px rgba(255, 180, 50, .6)); }
        .ribbon-scroll.right { transform: scaleX(-1); }

        .subtitle {
            margin-bottom: 20px;
            text-align: center;
            font-size: 15px;
            font-weight: 500;
            color: var(--text-soft);
        }

        /* Form fields */
        .auth-form { display: flex; flex-direction: column; gap: 14px; }

        .field {
            display: flex;
            align-items: center;
            height: 54px;
            border: 1.5px solid var(--gold-line);
            border-radius: 14px;
            background: linear-gradient(180deg, rgba(38, 2, 4, .78), rgba(60, 4, 8, .62));
            box-shadow: inset 0 2px 8px rgba(0, 0, 0, .45), 0 0 6px rgba(255, 180, 50, .2);
            transition: border-color .2s, box-shadow .2s;
        }

        .field:focus-within {
            border-color: #ffd76a;
            box-shadow: inset 0 2px 8px rgba(0, 0, 0, .45), 0 0 14px rgba(255, 200, 80, .55);
        }

        .field.has-error {
            border-color: #ff7a6b;
            box-shadow: inset 0 2px 8px rgba(0, 0, 0, .45), 0 0 10px rgba(255, 90, 80, .45);
        }

        .field-icon { flex: none; display: grid; place-items: center; width: 54px; color: var(--cream); }

        .icon { display: block; width: 24px; height: 24px; }

        .field input {
            flex: 1;
            min-width: 0;
            height: 100%;
            padding: 0 12px 0 2px;
            border: 0;
            outline: 0;
            background: transparent;
            color: #fff;
            font: inherit;
            font-size: 16px;
        }

        .field input::placeholder { color: #f1e2c4; opacity: .92; }

        .field input:-webkit-autofill {
            -webkit-text-fill-color: #fff;
            caret-color: #fff;
            transition: background-color 9999s ease-out;
        }

        .field-divider { flex: none; align-self: stretch; width: 1px; margin: 12px 0; background: rgba(233, 178, 60, .45); }
        .field-divider + input { padding-left: 14px; }

        .dial-code { position: relative; display: flex; align-items: center; }

        .dial-select {
            height: 52px;
            padding: 0 28px 0 14px;
            border: 0;
            outline: 0;
            appearance: none;
            background: transparent;
            color: #fff;
            font: inherit;
            font-size: 16px;
            cursor: pointer;
        }

        .dial-select:focus-visible { text-decoration: underline; text-underline-offset: 4px; }
        .dial-select option { background: #3a0608; color: #fff; }
        .dial-chevron { position: absolute; right: 7px; width: 16px; height: 16px; color: var(--cream); pointer-events: none; }

        .field-toggle {
            flex: none;
            display: grid;
            place-items: center;
            width: 52px;
            height: 100%;
            border: 0;
            background: transparent;
            color: var(--cream);
            cursor: pointer;
        }

        .field-toggle:focus-visible { outline: 2px solid #ffd76a; outline-offset: -8px; border-radius: 12px; }
        .field-toggle .icon-shown,
        .field-toggle[aria-pressed="true"] .icon-hidden { display: none; }
        .field-toggle[aria-pressed="true"] .icon-shown { display: block; }

        .field-error { margin: 6px 4px 0; font-size: 13px; color: var(--error); }

        .remember {
            display: flex;
            align-items: center;
            gap: 10px;
            width: fit-content;
            padding: 0 4px;
            font-size: 14px;
            color: var(--text-soft);
            cursor: pointer;
            user-select: none;
        }

        .remember input { width: 18px; height: 18px; accent-color: #f5b52c; cursor: pointer; }

        /* Gold button */
        .btn-gold {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            width: 100%;
            height: 60px;
            margin-top: 12px;
            overflow: hidden;
            border: 0;
            border-radius: 16px;
            background: linear-gradient(180deg, #fff2b0 0%, #ffd65c 30%, #f5b52c 62%, #e39a14 100%);
            box-shadow:
                inset 0 0 0 2px #fff0a8,
                0 4px 0 #a5650a,
                0 8px 22px rgba(0, 0, 0, .45),
                0 0 18px rgba(255, 200, 70, .45);
            color: #3a1600;
            font-family: 'Lilita One', 'Poppins', sans-serif;
            font-size: 29px;
            letter-spacing: .5px;
            text-shadow: 0 1px 0 rgba(255, 255, 255, .45);
            cursor: pointer;
            transition: transform .1s, box-shadow .1s, filter .2s;
        }

        .btn-gold::before {
            content: '';
            position: absolute;
            inset: 3px 10px 52% 10px;
            border-radius: 12px 12px 40% 40% / 12px 12px 14px 14px;
            background: linear-gradient(180deg, rgba(255, 255, 255, .7), rgba(255, 255, 255, .06));
            pointer-events: none;
        }

        .btn-gold > * { position: relative; }
        .btn-gold .icon { width: 32px; height: 32px; }
        .btn-gold:hover { filter: brightness(1.06); }

        .btn-gold:active {
            transform: translateY(2px);
            box-shadow: inset 0 0 0 2px #fff0a8, 0 2px 0 #a5650a, 0 4px 14px rgba(0, 0, 0, .45), 0 0 18px rgba(255, 200, 70, .45);
        }

        .btn-gold:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
        .btn-gold:disabled { filter: saturate(.7) brightness(.9); cursor: progress; }

        .switch-link { margin-top: 20px; text-align: center; font-size: 16px; color: #fff; }

        .switch-link a {
            margin-left: 6px;
            color: #ffe14d;
            font-size: 19px;
            font-weight: 800;
            text-decoration: underline;
            text-decoration-thickness: 2px;
            text-underline-offset: 4px;
            text-shadow: 0 0 10px rgba(255, 220, 80, .45);
        }

        .switch-link a:focus-visible { outline: 2px solid #ffe14d; outline-offset: 3px; border-radius: 4px; }

        /* Floor props */
        .props {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            min-height: 150px;
            margin-top: auto;
            padding: 22px 0 22px;
            pointer-events: none;
        }

        .dice-stack { position: relative; width: min(46%, 200px); aspect-ratio: 200 / 140; }
        .dice { display: block; width: 100%; height: 100%; filter: drop-shadow(0 10px 8px rgba(0, 0, 0, .45)); }

        /* Still 3D dice (resources/js/jhindi-mindi/auth-dice.js); the flat SVG dice stay as the fallback without WebGL. */
        .dice-canvas {
            position: absolute;
            inset: -8% -6% -10%;
            width: 112%;
            height: 118%;
            opacity: 0;
            filter: drop-shadow(0 0 3px rgba(255, 226, 120, .95)) drop-shadow(0 0 10px rgba(255, 190, 50, .75)) drop-shadow(0 0 22px rgba(255, 160, 20, .45));
            transition: opacity .4s;
        }

        .dice-stack.has-3d-dice .dice { visibility: hidden; }
        .dice-stack.has-3d-dice .dice-canvas { opacity: 1; animation: dice-glow 2.6s ease-in-out infinite alternate; }

        @keyframes dice-glow {
            to { filter: drop-shadow(0 0 4px rgba(255, 236, 150, 1)) drop-shadow(0 0 14px rgba(255, 200, 60, .9)) drop-shadow(0 0 30px rgba(255, 170, 30, .6)); }
        }

        .floor-crown {
            width: min(32%, 140px);
            margin-right: 18px;
            transform: rotate(9deg);
            filter: drop-shadow(0 12px 10px rgba(0, 0, 0, .55)) drop-shadow(0 0 14px rgba(255, 190, 60, .35));
        }

        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; }
            .dice-stack.has-3d-dice .dice-canvas { animation: none; }
        }
    </style>
    {{ $styles ?? '' }}
    @vite('resources/js/jhindi-mindi/auth-dice.js')
</head>
<body>
    <svg class="svg-defs" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="authGold" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#fff6b8"/>
                <stop offset=".45" stop-color="#f8c740"/>
                <stop offset=".8" stop-color="#c4810f"/>
                <stop offset="1" stop-color="#8a5a06"/>
            </linearGradient>
            <linearGradient id="authRuby" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#ff8a8a"/>
                <stop offset=".4" stop-color="#e3262f"/>
                <stop offset="1" stop-color="#7e0a12"/>
            </linearGradient>
            <linearGradient id="authDieTop" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#fffdf5"/>
                <stop offset="1" stop-color="#f4e8cc"/>
            </linearGradient>
            <linearGradient id="authDieLeft" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#f5e6c4"/>
                <stop offset="1" stop-color="#dcc493"/>
            </linearGradient>
            <linearGradient id="authDieRight" x1="1" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#e2cb98"/>
                <stop offset="1" stop-color="#c3a56c"/>
            </linearGradient>
        </defs>
    </svg>

    <main @class(['stage', 'has-bottom-nav' => $withBottomNav])>
        <div class="drape-tail left" aria-hidden="true"></div>
        <div class="drape-tail right" aria-hidden="true"></div>
        <div class="drape left" aria-hidden="true"></div>
        <div class="drape right" aria-hidden="true"></div>
        <div class="pillar left" aria-hidden="true"></div>
        <div class="pillar right" aria-hidden="true"></div>
        <div class="pedestal left" aria-hidden="true"></div>
        <div class="pedestal right" aria-hidden="true"></div>
        <div class="floor" aria-hidden="true"></div>

        <div class="content">
            <header class="brand">
                <svg class="brand-crown" viewBox="0 0 120 86" aria-hidden="true">{!! $crownSvg !!}</svg>
                <div class="title-row">
                    @foreach (['left', 'right'] as $laurelSide)
                        @if ($laurelSide === 'right')
                            <h1 class="title gold-text">Jhindi Mindi</h1>
                        @endif
                        <svg class="laurel {{ $laurelSide }}" viewBox="0 0 34 60" aria-hidden="true">
                            <path d="M30 56 C10 46 2 26 16 4" stroke="#d99a10" stroke-width="2.4" fill="none" stroke-linecap="round"/>
                            @foreach ($laurelLeaves as [$leafX, $leafY, $leafAngle])
                                <ellipse cx="{{ $leafX }}" cy="{{ $leafY }}" rx="7.5" ry="3.4" fill="url(#authGold)" stroke="#8a5a06" stroke-width=".6" transform="rotate({{ $leafAngle }} {{ $leafX }} {{ $leafY }})"/>
                            @endforeach
                        </svg>
                    @endforeach
                </div>
                <div class="suit-divider" aria-hidden="true">
                    <span class="suit-gold">&#9827;&#xFE0E;</span>
                    <span class="suit-red">&#9830;&#xFE0E;</span>
                    <span class="suit-dark">&#9824;&#xFE0E;</span>
                    <span class="suit-red">&#9829;&#xFE0E;</span>
                </div>
            </header>

            <section class="card" aria-labelledby="auth-heading">
                <div class="ribbon">
                    <svg class="ribbon-scroll left" viewBox="0 0 26 30" aria-hidden="true">
                        <path d="M25 15 C18 15 15 8 9 8 C4 8 2 12 4 15 C6 18 10 17 10 14 C10 12 8 11 7 12" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>
                        <path d="M25 15 C18 15 15 22 9 23" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                    <div class="ribbon-plate">
                        <h2 class="ribbon-title gold-text" id="auth-heading">{{ $heading }}</h2>
                    </div>
                    <svg class="ribbon-scroll right" viewBox="0 0 26 30" aria-hidden="true">
                        <path d="M25 15 C18 15 15 8 9 8 C4 8 2 12 4 15 C6 18 10 17 10 14 C10 12 8 11 7 12" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/>
                        <path d="M25 15 C18 15 15 22 9 23" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                </div>

                <p class="subtitle">{{ $subtitle }}</p>

                {{ $slot }}
            </section>

            <div class="props" aria-hidden="true">
                <div class="dice-stack" data-auth-dice>
                    <svg class="dice" viewBox="0 0 200 140">
                        {!! $isometricDie(132, 50, 30, ['top' => 'club', 'left' => 'diamond', 'right' => 'spade']) !!}
                        {!! $isometricDie(58, 62, 36, ['top' => 'heart', 'left' => 'spade', 'right' => 'club']) !!}
                        {!! $isometricDie(108, 90, 30, ['top' => 'diamond', 'left' => 'heart', 'right' => 'diamond']) !!}
                    </svg>
                    <canvas class="dice-canvas" data-dice-canvas></canvas>
                </div>
                <svg class="floor-crown" viewBox="0 0 120 86">{!! $crownSvg !!}</svg>
            </div>
        </div>
    </main>

    @if ($withBottomNav)
        <x-bottom-nav />
        <x-money-added-dialog reload-on-close />
    @endif

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            const passwordInput = document.getElementById(toggle.dataset.passwordToggle);

            toggle.addEventListener('click', () => {
                const isVisible = passwordInput.type === 'text';

                passwordInput.type = isVisible ? 'password' : 'text';
                toggle.setAttribute('aria-pressed', String(! isVisible));
                toggle.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
            });
        });

        document.querySelectorAll('[data-digits-only]').forEach((digitsInput) => {
            digitsInput.addEventListener('input', () => {
                digitsInput.value = digitsInput.value.replace(/\D+/g, '');
            });
        });

        document.querySelectorAll('.auth-form').forEach((authForm) => {
            authForm.addEventListener('submit', () => {
                authForm.querySelector('[type="submit"]').disabled = true;
            });
        });
    </script>

    {{ $scripts ?? '' }}
</body>
</html>
