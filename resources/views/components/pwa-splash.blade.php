{{-- Custom PWA / App Launch Splash Screen: 4-Tile Puzzle Snap + Impact Ripple + Shine Sweep + Curtain Lift --}}
@php
    $splashLogo = !empty($appLogoActive) ? $appLogoActive : asset('logo.png');
    $splashAppName = $appName ?? config('app.name', 'MAS-PKL');
@endphp

<div id="mas-pkl-splash" aria-hidden="true">
    <style>
        #mas-pkl-splash {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background-color: #ffffff;
            transition: transform 0.42s cubic-bezier(0.76, 0, 0.24, 1), opacity 0.36s ease;
            will-change: transform, opacity;
            user-select: none;
            -webkit-user-select: none;
        }
        html.dark #mas-pkl-splash {
            background-color: #0f172a;
        }
        #mas-pkl-splash.splash-hide {
            display: none !important;
        }
        #mas-pkl-splash.splash-exit {
            transform: translateY(-100%);
            opacity: 0.96;
            pointer-events: none;
        }

        .splash-stage {
            position: relative;
            width: 112px;
            height: 112px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Impact Ring when the 4 tiles snap together */
        .splash-ring {
            position: absolute;
            inset: 0;
            border-radius: 28px;
            border: 2.5px solid #2563eb;
            opacity: 0;
            transform: scale(0.82);
            animation: splashRingPop 0.55s cubic-bezier(0.16, 1, 0.3, 1) 0.50s forwards;
            pointer-events: none;
        }

        /* Logo Assembly Wrapper (micro impact bounce + shine clip) */
        .splash-logo-wrap {
            position: relative;
            width: 104px;
            height: 104px;
            border-radius: 24px;
            overflow: hidden;
            animation: splashLockPulse 0.32s cubic-bezier(0.34, 1.56, 0.64, 1) 0.50s forwards;
        }

        /* 4 Quadrant Logo Tiles */
        .splash-tile {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: contain;
            opacity: 0;
            will-change: transform, opacity;
        }
        .splash-tile-tl {
            clip-path: inset(0 50% 50% 0);
            transform: translate3d(-44px, -44px, 0) rotate(-14deg) scale(0.74);
            animation: splashTileSnap 0.54s cubic-bezier(0.22, 1.28, 0.36, 1) 0.04s forwards;
        }
        .splash-tile-tr {
            clip-path: inset(0 0 50% 50%);
            transform: translate3d(44px, -44px, 0) rotate(14deg) scale(0.74);
            animation: splashTileSnap 0.54s cubic-bezier(0.22, 1.28, 0.36, 1) 0.08s forwards;
        }
        .splash-tile-bl {
            clip-path: inset(50% 50% 0 0);
            transform: translate3d(-44px, 44px, 0) rotate(14deg) scale(0.74);
            animation: splashTileSnap 0.54s cubic-bezier(0.22, 1.28, 0.36, 1) 0.11s forwards;
        }
        .splash-tile-br {
            clip-path: inset(50% 0 0 50%);
            transform: translate3d(44px, 44px, 0) rotate(-14deg) scale(0.74);
            animation: splashTileSnap 0.54s cubic-bezier(0.22, 1.28, 0.36, 1) 0.14s forwards;
        }

        /* Crisp diagonal light sweep across the assembled logo */
        .splash-shine {
            position: absolute;
            top: -20%;
            left: -130%;
            width: 65%;
            height: 140%;
            background: rgba(255, 255, 255, 0.55);
            transform: skewX(-24deg);
            animation: splashShineSweep 0.42s ease-out 0.56s forwards;
            pointer-events: none;
        }

        /* Brand Wordmark */
        .splash-brand {
            margin-top: 20px;
            text-align: center;
            opacity: 0;
            transform: translateY(12px);
            animation: splashBrandUp 0.42s cubic-bezier(0.16, 1, 0.3, 1) 0.52s forwards;
        }
        .splash-title {
            font-family: 'Outfit', system-ui, -apple-system, sans-serif;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: 0.08em;
            color: #1e3a8a;
            line-height: 1.2;
        }
        html.dark .splash-title {
            color: #f8fafc;
        }
        .splash-bar {
            width: 44px;
            height: 3px;
            border-radius: 999px;
            background-color: #2563eb;
            margin: 8px auto 7px auto;
            transform: scaleX(0);
            animation: splashBarExpand 0.38s cubic-bezier(0.16, 1, 0.3, 1) 0.62s forwards;
        }
        .splash-sub {
            font-family: 'Outfit', system-ui, -apple-system, sans-serif;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: #64748b;
        }
        html.dark .splash-sub {
            color: #94a3b8;
        }

        @keyframes splashTileSnap {
            0% {
                opacity: 0;
            }
            35% {
                opacity: 1;
            }
            100% {
                opacity: 1;
                transform: translate3d(0, 0, 0) rotate(0deg) scale(1);
            }
        }
        @keyframes splashLockPulse {
            0% { transform: scale(1); }
            45% { transform: scale(1.06); }
            100% { transform: scale(1); }
        }
        @keyframes splashRingPop {
            0% {
                opacity: 0.7;
                transform: scale(0.88);
            }
            100% {
                opacity: 0;
                transform: scale(1.62);
            }
        }
        @keyframes splashShineSweep {
            0% { left: -130%; opacity: 0.9; }
            100% { left: 160%; opacity: 0; }
        }
        @keyframes splashBrandUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        @keyframes splashBarExpand {
            to {
                transform: scaleX(1);
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .splash-tile {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
            .splash-ring, .splash-shine {
                display: none !important;
            }
            .splash-brand {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
            .splash-bar {
                animation: none !important;
                transform: scaleX(1) !important;
            }
        }
    </style>

    <div class="splash-stage">
        <div class="splash-ring"></div>
        <div class="splash-logo-wrap">
            <img src="{{ $splashLogo }}" alt="{{ $splashAppName }}" class="splash-tile splash-tile-tl">
            <img src="{{ $splashLogo }}" alt="" class="splash-tile splash-tile-tr">
            <img src="{{ $splashLogo }}" alt="" class="splash-tile splash-tile-bl">
            <img src="{{ $splashLogo }}" alt="" class="splash-tile splash-tile-br">
            <div class="splash-shine"></div>
        </div>
    </div>

    <div class="splash-brand">
        <div class="splash-title">{{ $splashAppName }}</div>
        <div class="splash-bar"></div>
        <div class="splash-sub">SMK Negeri 1 Ciamis</div>
    </div>
</div>

<script>
(function () {
    const splash = document.getElementById('mas-pkl-splash');
    if (!splash) return;

    const SPLASH_KEY = 'mas_pkl_splash_shown';
    const params = new URLSearchParams(window.location.search);
    const forceReplay = params.get('replay_splash') === '1';

    // Jalankan hanya 1x per sesi buka app/tab (kecuali diminta replay_splash=1)
    if (!forceReplay && sessionStorage.getItem(SPLASH_KEY) === '1') {
        splash.classList.add('splash-hide');
        splash.remove();
        return;
    }

    sessionStorage.setItem(SPLASH_KEY, '1');

    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const holdDuration = prefersReduced ? 300 : 1120;

    setTimeout(function () {
        splash.classList.add('splash-exit');
        setTimeout(function () {
            if (splash.parentNode) {
                splash.remove();
            }
        }, 440);
    }, holdDuration);
})();
</script>
