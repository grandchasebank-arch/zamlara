<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ \App\Support\SiteBranding::name() }}</title>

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
        {{-- Shown until React mounts (hard refresh / first visit). Removed in app.tsx. --}}
        <style>
            html, body {
                margin: 0;
                min-height: 100%;
            }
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
            #app-boot-loader[hidden] {
                display: none;
            }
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
            @keyframes app-boot-spin {
                to { transform: rotate(360deg); }
            }
        </style>

        @routes
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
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
        @inertia
    </body>
</html>
