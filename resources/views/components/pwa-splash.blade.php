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
            transition: transform 0.45s cubic-bezier(0.76, 0, 0.24, 1), opacity 0.38s ease;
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

        /* Impact Ring when the 4 tiles snap together */
        .splash-ring {
            position: absolute;
            inset: 0;
            border-radius: 28px;
            border: 3px solid #2563eb;
            opacity: 0;
            transform: scale(0.82);
            pointer-events: none;
        }
        #mas-pkl-splash.splash-play .splash-ring {
            animation: splashRingPop 0.58s cubic-bezier(0.16, 1, 0.3, 1) 0.72s both;
        }

        /* Logo Assembly Wrapper — MUST be overflow: visible so 4 corner tiles fly in visibly! */
        .splash-logo-wrap {
            position: relative;
            width: 108px;
            height: 108px;
            overflow: visible;
        }
        #mas-pkl-splash.splash-play .splash-logo-wrap {
            animation: splashLockPulse 0.34s cubic-bezier(0.34, 1.56, 0.64, 1) 0.70s both;
        }

        /* 4 Quadrant Logo Tiles starting clearly separated in 4 corners */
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
            -webkit-clip-path: inset(0 50% 50% 0);
            transform: translate3d(-78px, -78px, 0) rotate(-22deg) scale(0.68);
        }
        .splash-tile-tr {
            clip-path: inset(0 0 50% 50%);
            -webkit-clip-path: inset(0 0 50% 50%);
            transform: translate3d(78px, -78px, 0) rotate(22deg) scale(0.68);
        }
        .splash-tile-bl {
            clip-path: inset(50% 50% 0 0);
            -webkit-clip-path: inset(50% 50% 0 0);
            transform: translate3d(-78px, 78px, 0) rotate(22deg) scale(0.68);
        }
        .splash-tile-br {
            clip-path: inset(50% 0 0 50%);
            -webkit-clip-path: inset(50% 0 0 50%);
            transform: translate3d(78px, 78px, 0) rotate(-22deg) scale(0.68);
        }

        #mas-pkl-splash.splash-play .splash-tile-tl {
            animation: splashTileSnapTL 0.68s cubic-bezier(0.22, 1.24, 0.36, 1) 0.05s both;
        }
        #mas-pkl-splash.splash-play .splash-tile-tr {
            animation: splashTileSnapTR 0.68s cubic-bezier(0.22, 1.24, 0.36, 1) 0.10s both;
        }
        #mas-pkl-splash.splash-play .splash-tile-bl {
            animation: splashTileSnapBL 0.68s cubic-bezier(0.22, 1.24, 0.36, 1) 0.14s both;
        }
        #mas-pkl-splash.splash-play .splash-tile-br {
            animation: splashTileSnapBR 0.68s cubic-bezier(0.22, 1.24, 0.36, 1) 0.18s both;
        }

        /* Separate clipped container strictly for the diagonal shine sweep */
        .splash-shine-mask {
            position: absolute;
            inset: 0;
            border-radius: 24px;
            overflow: hidden;
            pointer-events: none;
        }
        .splash-shine {
            position: absolute;
            top: -20%;
            left: -140%;
            width: 65%;
            height: 140%;
            background: rgba(255, 255, 255, 0.6);
            transform: skewX(-24deg);
            opacity: 0;
        }
        #mas-pkl-splash.splash-play .splash-shine {
            animation: splashShineSweep 0.44s ease-out 0.78s both;
        }

        /* Brand Wordmark */
        .splash-brand {
            margin-top: 22px;
            text-align: center;
            opacity: 0;
            transform: translateY(14px);
        }
        #mas-pkl-splash.splash-play .splash-brand {
            animation: splashBrandUp 0.44s cubic-bezier(0.16, 1, 0.3, 1) 0.72s both;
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
            animation: splashBarExpand 0.40s cubic-bezier(0.16, 1, 0.3, 1) 0.82s both;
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

        @keyframes splashTileSnapTL {
            0% { opacity: 0; transform: translate3d(-78px, -78px, 0) rotate(-22deg) scale(0.68); }
            25% { opacity: 1; }
            100% { opacity: 1; transform: translate3d(0, 0, 0) rotate(0deg) scale(1); }
        }
        @keyframes splashTileSnapTR {
            0% { opacity: 0; transform: translate3d(78px, -78px, 0) rotate(22deg) scale(0.68); }
            25% { opacity: 1; }
            100% { opacity: 1; transform: translate3d(0, 0, 0) rotate(0deg) scale(1); }
        }
        @keyframes splashTileSnapBL {
            0% { opacity: 0; transform: translate3d(-78px, 78px, 0) rotate(22deg) scale(0.68); }
            25% { opacity: 1; }
            100% { opacity: 1; transform: translate3d(0, 0, 0) rotate(0deg) scale(1); }
        }
        @keyframes splashTileSnapBR {
            0% { opacity: 0; transform: translate3d(78px, 78px, 0) rotate(-22deg) scale(0.68); }
            25% { opacity: 1; }
            100% { opacity: 1; transform: translate3d(0, 0, 0) rotate(0deg) scale(1); }
        }
        @keyframes splashLockPulse {
            0% { transform: scale(1); }
            45% { transform: scale(1.07); }
            100% { transform: scale(1); }
        }
        @keyframes splashRingPop {
            0% { opacity: 0.78; transform: scale(0.86); }
            100% { opacity: 0; transform: scale(1.68); }
        }
        @keyframes splashShineSweep {
            0% { left: -140%; opacity: 0.95; }
            100% { left: 165%; opacity: 0; }
        }
        @keyframes splashBrandUp {
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes splashBarExpand {
            to { transform: scaleX(1); }
        }

        @media (prefers-reduced-motion: reduce) {
            .splash-tile {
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
        <div class="splash-logo-wrap">
            <img src="{{ $splashLogo }}" alt="{{ $splashAppName }}" class="splash-tile splash-tile-tl" id="splash-logo-probe">
            <img src="{{ $splashLogo }}" alt="" class="splash-tile splash-tile-tr">
            <img src="{{ $splashLogo }}" alt="" class="splash-tile splash-tile-bl">
            <img src="{{ $splashLogo }}" alt="" class="splash-tile splash-tile-br">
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

        // Tunggu 2 animation frame agar posisi awal 4 sudut benar-benar ter-paint dulu sebelum meluncur
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                splash.classList.add('splash-play');

                const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                const holdDuration = prefersReduced ? 320 : 1480;

                setTimeout(function () {
                    splash.classList.add('splash-exit');
                    setTimeout(function () {
                        if (splash.parentNode) {
                            splash.remove();
                        }
                    }, 480);
                }, holdDuration);
            });
        });
    }

    const probe = document.getElementById('splash-logo-probe');
    if (probe && probe.complete && probe.naturalWidth > 0) {
        setTimeout(startAnimation, 80);
    } else if (probe) {
        probe.addEventListener('load', () => setTimeout(startAnimation, 60), { once: true });
        probe.addEventListener('error', startAnimation, { once: true });
        // Fallback safety timer jika gambar lambat
        setTimeout(startAnimation, 450);
    } else {
        startAnimation();
    }
})();
</script>
