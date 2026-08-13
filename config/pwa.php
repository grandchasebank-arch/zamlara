<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Progressive Web App (Cobalt-aligned install shell)
    |--------------------------------------------------------------------------
    */

    'enabled' => env('PWA_ENABLED', true),

    'short_name' => env('PWA_SHORT_NAME'), // null → SiteBranding::name()

    'start_url' => env('PWA_START_URL', '/dashboard'),

    'display' => env('PWA_DISPLAY', 'standalone'),

    'scope' => env('PWA_SCOPE', '/'),

    /*
     | theme-color meta + manifest colors (Cobalt statusBarColors pattern).
     | Light/dark pairs for mobile vs desktop; derived from portal page_bg when unset.
     */
    'status_bar' => [
        'mobile' => [
            'light' => env('PWA_STATUS_BAR_MOBILE_LIGHT', '#ffffff'),
            'dark' => env('PWA_STATUS_BAR_MOBILE_DARK', '#0a0a0a'),
        ],
        'desktop' => [
            'light' => env('PWA_STATUS_BAR_DESKTOP_LIGHT', '#f9fafb'),
            'dark' => env('PWA_STATUS_BAR_DESKTOP_DARK', '#131313'),
        ],
    ],

    'background_color' => [
        'light' => env('PWA_BACKGROUND_LIGHT', '#ffffff'),
        'dark' => env('PWA_BACKGROUND_DARK', '#0a0a0a'),
    ],

    'theme_color' => [
        'light' => env('PWA_THEME_COLOR_LIGHT', '#ffffff'),
        'dark' => env('PWA_THEME_COLOR_DARK', '#0a0a0a'),
    ],

    'icons' => [
        'directory' => 'icons',
        'favicon' => 'icons/favicon.png',
        'apple_touch' => 'icons/apple-touch-icon.png',
        'sizes' => [
            ['src' => 'icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => 'icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
            [
                'src' => 'icons/icon-maskable-512.png',
                'sizes' => '512x512',
                'type' => 'image/png',
                'purpose' => 'maskable',
            ],
        ],
    ],

];
