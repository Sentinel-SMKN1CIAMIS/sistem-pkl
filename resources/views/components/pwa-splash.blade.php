{{-- Custom PWA / App Launch Splash Screen: 4-Tile Physical Puzzle Snap + Impact Ring + Shine Sweep + Curtain Lift --}}
@php
    // Gunakan icon 192x192 (32KB) agar decode instan (<30ms) — hindari logo.png (1MB) yang bikin animasi telat muncul
    $splashLogo = file_exists(public_path('icons/icon-192x192.png'))
        ? asset('icons/icon-192x192.png')
        : (!empty($appLogoActive) ? $appLogoActive : asset('logo.png'));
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
            transition: transform 0.44s cubic-bezier(0.76, 0, 0.24, 1), opacity 0.36s ease;
            will-change: transform, opacity;
            user-select: none;
            -webkit-user-select: none;
            overflow: hidden;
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
            overflow: visible;
        }

        /* Solid blue impact ring when the 4 puzzle tiles lock */
        .splash-ring {
            position: absolute;
            inset: -4px;
            border-radius: 30px;
            border: 3px solid #2563eb;
            opacity: 0;
            transform: scale(0.84);
            pointer-events: none;
        }
        #mas-pkl-splash.splash-play .splash-ring {
            animation: splashRingPop 0.56s cubic-bezier(0.16, 1, 0.3, 1) 0.68s both;
        }

        /* 2x2 Grid of 4 Physical Puzzle Tiles (each 56x56 = 112x112 assembled) */
        .splash-puzzle {
            position: relative;
            width: 112px;
            height: 112px;
            display: grid;
            grid-template-columns: 56px 56px;
            grid-template-rows: 56px 56px;
            gap: 0;
            overflow: visible;
        }
        #mas-pkl-splash.splash-play .splash-puzzle {
            animation: splashLockPulse 0.32s cubic-bezier(0.34, 1.56, 0.64, 1) 0.66s both;
        }

        .splash-piece {
            width: 56px;
            height: 56px;
            background-image: url('{{ $splashLogo }}');
            background-size: 112px 112px;
            background-repeat: no-repeat;
            opacity: 0;
            will-change: transform, opacity;
        }
        .splash-piece-tl {
            background-position: 0px 0px;
            border-top-left-radius: 22px;
            transform: translate3d(-96px, -96px, 0) rotate(-26deg) scale(0.65);
        }
        .splash-piece-tr {
            background-position: -56px 0px;
            border-top-right-radius: 22px;
            transform: translate3d(96px, -96px, 0) rotate(26deg) scale(0.65);
        }
        .splash-piece-bl {
            background-position: 0px -56px;
            border-bottom-left-radius: 22px;
            transform: translate3d(-96px, 96px, 0) rotate(26deg) scale(0.65);
        }
        .splash-piece-br {
            background-position: -56px -56px;
            border-bottom-right-radius: 22px;
            transform: translate3d(96px, 96px, 0) rotate(-26deg) scale(0.65);
        }

        #mas-pkl-splash.splash-play .splash-piece-tl {
            animation: splashPieceTL 0.66s cubic-bezier(0.22, 1.22, 0.36, 1) 0.02s both;
        }
        #mas-pkl-splash.splash-play .splash-piece-tr {
            animation: splashPieceTR 0.66s cubic-bezier(0.22, 1.22, 0.36, 1) 0.07s both;
        }
        #mas-pkl-splash.splash-play .splash-piece-bl {
            animation: splashPieceBL 0.66s cubic-bezier(0.22, 1.22, 0.36, 1) 0.11s both;
        }
        #mas-pkl-splash.splash-play .splash-piece-br {
            animation: splashPieceBR 0.66s cubic-bezier(0.22, 1.22, 0.36, 1) 0.15s both;
        }

        /* Crisp diagonal shine sweep inside its own clipped mask */
        .splash-shine-mask {
            position: absolute;
            inset: 0;
            border-radius: 22px;
            overflow: hidden;
            pointer-events: none;
        }
        .splash-shine {
            position: absolute;
            top: -20%;
            left: -140%;
            width: 65%;
            height: 140%;
            background: rgba(255, 255, 255, 0.65);
            transform: skewX(-24deg);
            opacity: 0;
        }
        #mas-pkl-splash.splash-play .splash-shine {
            animation: splashShineSweep 0.42s ease-out 0.74s both;
        }

        /* Brand Wordmark */
        .splash-brand {
            margin-top: 22px;
            text-align: center;
            opacity: 0;
            transform: translateY(14px);
        }
        #mas-pkl-splash.splash-play .splash-brand {
            animation: splashBrandUp 0.42s cubic-bezier(0.16, 1, 0.3, 1) 0.68s both;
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
            width: 46px;
            height: 3px;
            border-radius: 999px;
            background-color: #2563eb;
            margin: 8px auto 7px auto;
            transform: scaleX(0);
        }
        #mas-pkl-splash.splash-play .splash-bar {
            animation: splashBarExpand 0.38s cubic-bezier(0.16, 1, 0.3, 1) 0.78s both;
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

        @keyframes splashPieceTL {
            0%   { opacity: 0; transform: translate3d(-96px, -96px, 0) rotate(-26deg) scale(0.65); }
            20%  { opacity: 1; }
            100% { opacity: 1; transform: translate3d(0, 0, 0) rotate(0deg) scale(1); }
        }
        @keyframes splashPieceTR {
            0%   { opacity: 0; transform: translate3d(96px, -96px, 0) rotate(26deg) scale(0.65); }
            20%  { opacity: 1; }
            100% { opacity: 1; transform: translate3d(0, 0, 0) rotate(0deg) scale(1); }
        }
        @keyframes splashPieceBL {
            0%   { opacity: 0; transform: translate3d(-96px, 96px, 0) rotate(26deg) scale(0.65); }
            20%  { opacity: 1; }
            100% { opacity: 1; transform: translate3d(0, 0, 0) rotate(0deg) scale(1); }
        }
        @keyframes splashPieceBR {
            0%   { opacity: 0; transform: translate3d(96px, 96px, 0) rotate(-26deg) scale(0.65); }
            20%  { opacity: 1; }
            100% { opacity: 1; transform: translate3d(0, 0, 0) rotate(0deg) scale(1); }
        }
        @keyframes splashLockPulse {
            0%   { transform: scale(1); }
            45%  { transform: scale(1.07); }
            100% { transform: scale(1); }
        }
        @keyframes splashRingPop {
            0%   { opacity: 0.8; transform: scale(0.86); }
            100% { opacity: 0; transform: scale(1.68); }
        }
        @keyframes splashShineSweep {
            0%   { left: -140%; opacity: 0.95; }
            100% { left: 165%; opacity: 0; }
        }
        @keyframes splashBrandUp {
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes splashBarExpand {
            to { transform: scaleX(1); }
        }

        @media (prefers-reduced-motion: reduce) {
            .splash-piece {
                animation: none !important;
                opacity: 1 !important;
                transform: none !important;
            }
            .splash-ring, .splash-shine-mask {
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
        <div class="splash-puzzle">
            <div class="splash-piece splash-piece-tl"></div>
            <div class="splash-piece splash-piece-tr"></div>
            <div class="splash-piece splash-piece-bl"></div>
            <div class="splash-piece splash-piece-br"></div>
            <div class="splash-shine-mask">
                <div class="splash-shine"></div>
            </div>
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

    if (!forceReplay && sessionStorage.getItem(SPLASH_KEY) === '1') {
        splash.classList.add('splash-hide');
        splash.remove();
        return;
    }

    sessionStorage.setItem(SPLASH_KEY, '1');

    let started = false;
    function startAnimation() {
        if (started) return;
        started = true;

        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                splash.classList.add('splash-play');

                const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const holdDuration = prefersReduced ? 320 : 1420;

                setTimeout(function () {
                    splash.classList.add('splash-exit');
                    setTimeout(function () {
                        if (splash.parentNode) {
                            splash.remove();
                        }
                    }, 460);
                }, holdDuration);
            });
        });
    }

    // Pastikan icon 32KB benar-benar sudah ter-decode di GPU sebelum 4 keping puzzle mulai terbang
    const preloader = new Image();
    preloader.src = @json($splashLogo);
    if (typeof preloader.decode === 'function') {
        preloader.decode().then(startAnimation).catch(startAnimation);
    } else {
        preloader.onload = startAnimation;
        preloader.onerror = startAnimation;
    }
    setTimeout(startAnimation, 350);
})();
</script>
