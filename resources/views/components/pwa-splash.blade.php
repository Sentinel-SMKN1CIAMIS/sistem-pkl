{{-- Custom PWA / App Launch Splash Screen (Opsi B): Seamless Assembled Logo -> Shine & Brand -> 4-Corner Split + Door Open Reveal --}}
@php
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
            pointer-events: all;
            user-select: none;
            -webkit-user-select: none;
            overflow: hidden;
        }
        #mas-pkl-splash.splash-hide {
            display: none !important;
        }
        #mas-pkl-splash.splash-open {
            pointer-events: none;
        }

        /* 2 Seamless Split-Curtain Doors (Left & Right) */
        .splash-door {
            position: absolute;
            top: 0;
            bottom: 0;
            width: 50.5%;
            background-color: #ffffff;
            transition: transform 0.56s cubic-bezier(0.76, 0, 0.24, 1);
            will-change: transform;
        }
        html.dark .splash-door {
            background-color: #0f172a;
        }
        .splash-door-left {
            left: 0;
            border-right: 1px solid transparent;
        }
        .splash-door-right {
            right: 0;
            border-left: 1px solid transparent;
        }
        #mas-pkl-splash.splash-open .splash-door-left {
            transform: translate3d(-102%, 0, 0);
            border-right-color: rgba(37, 99, 235, 0.25);
        }
        #mas-pkl-splash.splash-open .splash-door-right {
            transform: translate3d(102%, 0, 0);
            border-left-color: rgba(37, 99, 235, 0.25);
        }

        /* Center Content Layer */
        .splash-center {
            position: relative;
            z-index: 2;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .splash-stage {
            position: relative;
            width: 128px;
            height: 128px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: visible;
        }

        /* Solid blue pulse ring */
        .splash-ring {
            position: absolute;
            inset: -4px;
            border-radius: 32px;
            border: 3px solid #2563eb;
            opacity: 0;
            transform: scale(0.9);
            pointer-events: none;
        }
        #mas-pkl-splash.splash-intro .splash-ring {
            animation: splashRingOut 0.5s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* 2x2 Assembled Logo Grid (Starts 100% UTUH matching OS splash!) */
        .splash-puzzle {
            position: relative;
            width: 128px;
            height: 128px;
            display: grid;
            grid-template-columns: 64px 64px;
            grid-template-rows: 64px 64px;
            gap: 0;
            overflow: visible;
        }

        .splash-piece {
            width: 64px;
            height: 64px;
            background-image: url('{{ $splashLogo }}');
            background-size: 128px 128px;
            background-repeat: no-repeat;
            opacity: 1;
            transform: translate3d(0, 0, 0) rotate(0deg) scale(1);
            will-change: transform, opacity;
            transition: transform 0.54s cubic-bezier(0.7, 0, 0.3, 1), opacity 0.42s ease;
        }
        .splash-piece-tl { background-position: 0px 0px; border-top-left-radius: 26px; }
        .splash-piece-tr { background-position: -64px 0px; border-top-right-radius: 26px; }
        .splash-piece-bl { background-position: 0px -64px; border-bottom-left-radius: 26px; }
        .splash-piece-br { background-position: -64px -64px; border-bottom-right-radius: 26px; }

        /* Split Open outward to 4 corners! */
        #mas-pkl-splash.splash-open .splash-piece-tl {
            transform: translate3d(-115px, -115px, 0) rotate(-20deg) scale(0.72);
            opacity: 0;
        }
        #mas-pkl-splash.splash-open .splash-piece-tr {
            transform: translate3d(115px, -115px, 0) rotate(20deg) scale(0.72);
            opacity: 0;
        }
        #mas-pkl-splash.splash-open .splash-piece-bl {
            transform: translate3d(-115px, 115px, 0) rotate(20deg) scale(0.72);
            opacity: 0;
        }
        #mas-pkl-splash.splash-open .splash-piece-br {
            transform: translate3d(115px, 115px, 0) rotate(-20deg) scale(0.72);
            opacity: 0;
        }

        /* Crisp diagonal shine sweep on assembled logo */
        .splash-shine-mask {
            position: absolute;
            inset: 0;
            border-radius: 26px;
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
        #mas-pkl-splash.splash-intro .splash-shine {
            animation: splashShineSweep 0.42s ease-out 0.04s both;
        }

        /* Brand Wordmark */
        .splash-brand {
            margin-top: 22px;
            text-align: center;
            opacity: 0;
            transform: translateY(10px);
            transition: transform 0.34s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.3s ease;
        }
        #mas-pkl-splash.splash-intro .splash-brand {
            opacity: 1;
            transform: translateY(0);
        }
        #mas-pkl-splash.splash-open .splash-brand {
            opacity: 0;
            transform: translateY(16px) scale(0.94);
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
            transition: transform 0.34s cubic-bezier(0.16, 1, 0.3, 1) 0.08s;
        }
        #mas-pkl-splash.splash-intro .splash-bar {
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

        @keyframes splashRingOut {
            0%   { opacity: 0.8; transform: scale(0.92); }
            100% { opacity: 0; transform: scale(1.65); }
        }
        @keyframes splashShineSweep {
            0%   { left: -140%; opacity: 0.95; }
            100% { left: 165%; opacity: 0; }
        }
    </style>

    <div class="splash-door splash-door-left"></div>
    <div class="splash-door splash-door-right"></div>

    <div class="splash-center">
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
    function runReveal() {
        if (started) return;
        started = true;

        void splash.offsetWidth;

        // Fase 1: Logo utuh nyambung dari OS -> kilau + ring biru + nama MAS-PKL (0.55s)
        requestAnimationFrame(function () {
            splash.classList.add('splash-intro');

            // Fase 2: Logo membelah 4 ke sudut + layar membelah 2 kiri-kanan membuka aplikasi!
            setTimeout(function () {
                splash.classList.add('splash-open');

                setTimeout(function () {
                    if (splash.parentNode) {
                        splash.remove();
                    }
                }, 600);
            }, 560);
        });
    }

    function onReady() {
        const preloader = new Image();
        preloader.src = @json($splashLogo);
        if (typeof preloader.decode === 'function') {
            preloader.decode().then(runReveal).catch(runReveal);
        } else {
            preloader.onload = runReveal;
            preloader.onerror = runReveal;
        }
        setTimeout(runReveal, 250);
    }

    if (document.readyState === 'complete') {
        onReady();
    } else {
        window.addEventListener('load', onReady, { once: true });
        setTimeout(onReady, 2200);
    }
})();
</script>
