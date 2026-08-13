<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="viewport-fit=cover, width=device-width, height=device-height, initial-scale=1, maximum-scale=1">
        <meta name="application-name" content="{{ \App\Support\SiteBranding::name() }}">
        <meta name="color-scheme" content="light dark">

        <title inertia>{{ \App\Support\SiteBranding::name() }}</title>

        @if (config('pwa.enabled', true))
            <meta name="mobile-web-app-capable" content="yes">
            <meta name="apple-mobile-web-app-capable" content="yes">
            {{-- default avoids drawing web content under the iOS status bar in Mobile Safari --}}
            <meta name="apple-mobile-web-app-status-bar-style" content="default">
            <meta name="apple-mobile-web-app-title" content="{{ config('pwa.short_name') ?: \App\Support\SiteBranding::name() }}">
            <meta name="theme-color" content="{{ config('pwa.theme_color.light', '#ffffff') }}" id="meta-theme-color">
            <link rel="icon" href="{{ \App\Support\PwaManifest::faviconUrl() }}">
            <link rel="apple-touch-icon" sizes="180x180" href="{{ \App\Support\PwaManifest::appleTouchIconUrl() }}">
            <link crossorigin="use-credentials" rel="manifest" href="{{ route('pwa.manifest') }}">
        @endif

        <link rel="preconnect" href="https://fonts.bunny.net">
        @php
            $portalFontUrl = \App\Support\PortalTheme::fontUrl();
        @endphp
        @if ($portalFontUrl)
            <link href="{{ $portalFontUrl }}" rel="stylesheet" />
        @else
            <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />
        @endif

        <style>{!! \App\Support\PortalTheme::cssVariablesBlock() !!}</style>

        {{-- Cobalt-style critical CSS: correct background + fade-in before React hydrates --}}
        <style>
            html, body {
                margin: 0;
                min-height: 100%;
            }
            #body-dark { background-color: #0a0a0a; color: #fafafa; }
            #body-light { background-color: #ffffff; color: #111827; }
            @media (prefers-color-scheme: dark) {
                body:not([id]) { background-color: #0a0a0a; color: #fafafa; }
            }
            #app-shell { opacity: 0; }
            #app-shell.loaded { opacity: 1; transition: opacity .2s ease-out; }
            #app-boot-loader {
                position: fixed;
                inset: 0;
                z-index: 9999;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 1rem;
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
                color: inherit;
                font-family: ui-sans-serif, system-ui, sans-serif;
            }
            #app-boot-loader[hidden] { display: none; }
            #app-boot-loader .boot-mark {
                width: 160px;
                height: 20px;
                object-fit: contain;
                opacity: 0.9;
            }
            #app-boot-loader .boot-spinner {
                width: 1.75rem;
                height: 1.75rem;
                border: 2px solid currentColor;
                border-top-color: transparent;
                border-radius: 9999px;
                opacity: 0.55;
                animation: app-boot-spin 0.7s linear infinite;
            }
            #app-boot-loader .boot-label {
                margin: 0;
                font-size: 0.8125rem;
                letter-spacing: 0.02em;
                opacity: 0.75;
            }
            @keyframes app-boot-spin { to { transform: rotate(360deg); } }
        </style>

        @if (config('pwa.enabled', true))
            <script>
                window.__PWA_BOOT__ = {!! \App\Support\PwaManifest::bootScriptJson() !!};
                (function () {
                    try {
                        var appearance = localStorage.getItem('appearance') || 'system';
                        var dark = appearance === 'dark' || (appearance === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                        document.documentElement.classList.toggle('dark', dark);
                        document.body.id = dark ? 'body-dark' : 'body-light';
                        var boot = window.__PWA_BOOT__ || {};
                        var colors = boot.statusBar || {};
                        var mobile = window.matchMedia('(max-width: 767px)').matches;
                        var palette = mobile ? (colors.mobile || {}) : (colors.desktop || {});
                        var themeColor = dark ? (palette.dark || '#0a0a0a') : (palette.light || '#ffffff');
                        var meta = document.getElementById('meta-theme-color');
                        if (meta) meta.setAttribute('content', themeColor);
                    } catch (e) {}
                })();
            </script>
        @endif

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased" id="body-light">
        <noscript>
            <style>#app-shell { opacity: 1 !important; }</style>
        </noscript>
        <div id="app-boot-loader" role="status" aria-live="polite" aria-label="Getting things ready">
            <img
                class="boot-mark"
                src="{{ \App\Support\SiteBranding::logoUrl() }}"
                alt=""
                width="160"
                height="20"
            />
            <div class="boot-spinner" aria-hidden="true"></div>
            <p class="boot-label">Getting things ready…</p>
        </div>
        <div id="app-shell">
            @inertia
        </div>
    </body>
</html>
