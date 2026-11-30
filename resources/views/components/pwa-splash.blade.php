{{-- Custom PWA / App Launch Splash Screen: 4-Tile Physical Puzzle Snap + Impact Ring + Shine Sweep + Curtain Lift --}}
@php
    // Gunakan icon 192x192 (32KB) agar decode instan (<30ms)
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
            transition: transform 0.46s cubic-bezier(0.76, 0, 0.24, 1), opacity 0.36s ease;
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
            opacity: 0.98;
            pointer-events: none;
        }

        .splash-stage {
            position: relative;
            width: 120px;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: visible;
        }

        /* Solid blue impact ring when the 4 puzzle tiles lock */
        .splash-ring {
            position: absolute;
            inset: -6px;
            border-radius: 32px;
            border: 3px solid #2563eb;
            opacity: 0;
            transform: scale(0.84);
            pointer-events: none;
        }
        #mas-pkl-splash.splash-play .splash-ring {
            animation: splashRingPop 0.58s cubic-bezier(0.16, 1, 0.3, 1) 0.74s both;
        }

        /* 2x2 Grid of 4 Physical Puzzle Tiles (each 60x60 = 120x120 assembled) */
        .splash-puzzle {
            position: relative;
            width: 120px;
            height: 120px;
            display: grid;
            grid-template-columns: 60px 60px;
            grid-template-rows: 60px 60px;
            gap: 0;
            overflow: visible;
        }
        #mas-pkl-splash.splash-play .splash-puzzle {
            animation: splashLockPulse 0.34s cubic-bezier(0.34, 1.56, 0.64, 1) 0.72s both;
        }

        .splash-piece {
            width: 60px;
            height: 60px;
            background-image: url('{{ $splashLogo }}');
            background-size: 120px 120px;
            background-repeat: no-repeat;
            will-change: transform, opacity;
            transition: transform 0.72s cubic-bezier(0.22, 1.24, 0.36, 1), opacity 0.28s ease;
        }
        .splash-piece-tl {
            background-position: 0px 0px;
            border-top-left-radius: 24px;
            transform: translate3d(-110px, -110px, 0) rotate(-28deg) scale(0.7);
            opacity: 0.9;
        }
        .splash-piece-tr {
            background-position: -60px 0px;
            border-top-right-radius: 24px;
            transform: translate3d(110px, -110px, 0) rotate(28deg) scale(0.7);
            opacity: 0.9;
            transition-delay: 0.05s;
        }
        .splash-piece-bl {
            background-position: 0px -60px;
            border-bottom-left-radius: 24px;
            transform: translate3d(-110px, 110px, 0) rotate(28deg) scale(0.7);
            opacity: 0.9;
            transition-delay: 0.09s;
        }
        .splash-piece-br {
            background-position: -60px -60px;
            border-bottom-right-radius: 24px;
            transform: translate3d(110px, 110px, 0) rotate(-28deg) scale(0.7);
            opacity: 0.9;
            transition-delay: 0.13s;
        }

        /* Target assembled state via CSS transition (works reliably on every mobile WebView) */
        #mas-pkl-splash.splash-play .splash-piece {
            transform: translate3d(0, 0, 0) rotate(0deg) scale(1);
            opacity: 1;
        }

        /* Crisp diagonal shine sweep inside its own clipped mask */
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
            background: rgba(255, 255, 255, 0.65);
            transform: skewX(-24deg);
            opacity: 0;
        }
        #mas-pkl-splash.splash-play .splash-shine {
            animation: splashShineSweep 0.44s ease-out 0.80s both;
        }

        /* Brand Wordmark */
        .splash-brand {
            margin-top: 24px;
            text-align: center;
            opacity: 0;
            transform: translateY(14px);
            transition: transform 0.44s cubic-bezier(0.16, 1, 0.3, 1) 0.72s, opacity 0.4s ease 0.72s;
        }
        #mas-pkl-splash.splash-play .splash-brand {
            opacity: 1;
            transform: translateY(0);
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
            width: 48px;
            height: 3px;
            border-radius: 999px;
            background-color: #2563eb;
            margin: 8px auto 7px auto;
            transform: scaleX(0);
            transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1) 0.84s;
        }
        #mas-pkl-splash.splash-play .splash-bar {
            transform: scaleX(1);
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

        @keyframes splashLockPulse {
            0%   { transform: scale(1); }
            45%  { transform: scale(1.08); }
            100% { transform: scale(1); }
        }
        @keyframes splashRingPop {
            0%   { opacity: 0.85; transform: scale(0.86); }
            100% { opacity: 0; transform: scale(1.72); }
        }
        @keyframes splashShineSweep {
            0%   { left: -140%; opacity: 0.95; }
            100% { left: 165%; opacity: 0; }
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

        // Paksa layout reflow agar browser pasti menggambar posisi awal 4 keping di 4 sudut dulu
        void splash.offsetWidth;

        // Tunggu 2 frame + jeda singkat setelah halaman benar-benar tampil (setelah splash OS Android hilang)
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                setTimeout(function () {
                    splash.classList.add('splash-play');

                    setTimeout(function () {
                        splash.classList.add('splash-exit');
                        setTimeout(function () {
                            if (splash.parentNode) {
                                splash.remove();
                            }
                        }, 500);
                    }, 1520);
                }, 120);
            });
        });
    }

    // Tunggu window 'load' selesai dulu (karena splash statis OS Android baru hilang setelah halaman load!)
    function onPageLoaded() {
        const preloader = new Image();
        preloader.src = @json($splashLogo);
        if (typeof preloader.decode === 'function') {
            preloader.decode().then(startAnimation).catch(startAnimation);
        } else {
            preloader.onload = startAnimation;
            preloader.onerror = startAnimation;
        }
        setTimeout(startAnimation, 300);
    }

    if (document.readyState === 'complete') {
        onPageLoaded();
    } else {
        window.addEventListener('load', onPageLoaded, { once: true });
        // Safety fallback jika ada aset eksternal yang lambat
        setTimeout(onPageLoaded, 2500);
    }
})();
</script>
