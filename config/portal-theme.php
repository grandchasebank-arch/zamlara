<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Portal theme (GrandBank dash2-aligned)
    |--------------------------------------------------------------------------
    | Edit here or via PORTAL_THEME_* env keys. Phase 1: config/env only.
    | Filament/DB overrides are deferred.
    */

    'colors' => [
        'primary' => env('PORTAL_THEME_PRIMARY', '#0ea5e9'),
        'primary_dark' => env('PORTAL_THEME_PRIMARY_DARK', '#0369a1'),
        'primary_light' => env('PORTAL_THEME_PRIMARY_LIGHT', '#38bdf8'),
        'secondary' => env('PORTAL_THEME_SECONDARY', '#14b8a6'),
        'accent' => env('PORTAL_THEME_ACCENT', '#ec4899'),
        'page_bg' => env('PORTAL_THEME_PAGE_BG', '#f9fafb'),
        'card_bg' => env('PORTAL_THEME_CARD_BG', '#ffffff'),
        'foreground' => env('PORTAL_THEME_FOREGROUND', '#111827'),
        'muted' => env('PORTAL_THEME_MUTED', '#6b7280'),
        'border' => env('PORTAL_THEME_BORDER', '#e5e7eb'),
        'primary_foreground' => env('PORTAL_THEME_PRIMARY_FOREGROUND', '#ffffff'),
    ],

    'typography' => [
        'font_family' => env(
            'PORTAL_THEME_FONT_FAMILY',
            "'Instrument Sans', ui-sans-serif, system-ui, sans-serif, 'Apple Color Emoji', 'Segoe UI Emoji'"
        ),
        'font_url' => env(
            'PORTAL_THEME_FONT_URL',
            'https://fonts.bunny.net/css?family=instrument-sans:400,500,600'
        ),
    ],

    'layout' => [
        'max_width' => env('PORTAL_THEME_MAX_WIDTH', '88rem'),
        'max_width_class' => env('PORTAL_THEME_MAX_WIDTH_CLASS', 'max-w-[88rem]'),
        'sidebar_width' => env('PORTAL_THEME_SIDEBAR_WIDTH', '16rem'),
        'content_padding' => env('PORTAL_THEME_CONTENT_PADDING', '1.5rem'),
        'mobile_nav_clearance' => env('PORTAL_THEME_MOBILE_NAV_CLEARANCE', '7.5rem'),
        'card_radius' => env('PORTAL_THEME_CARD_RADIUS', '0.75rem'),
        'default_page_max_width' => env('PORTAL_THEME_DEFAULT_PAGE_MAX_WIDTH', '7xl'),
        /*
         | Per-page content width keys (PortalMaxWidth: full|4xl|7xl|8xl).
         | Form-heavy pages stay at 4xl; dashboard uses the wide shell.
         */
        'pages' => [
            'dashboard' => env('PORTAL_THEME_PAGE_DASHBOARD_MAX', '8xl'),
            'notifications' => env('PORTAL_THEME_PAGE_NOTIFICATIONS_MAX', '7xl'),
            'deposits' => env('PORTAL_THEME_PAGE_DEPOSITS_MAX', '4xl'),
            'upgrades' => env('PORTAL_THEME_PAGE_UPGRADES_MAX', '4xl'),
            'receipts' => env('PORTAL_THEME_PAGE_RECEIPTS_MAX', '4xl'),
            'profile' => env('PORTAL_THEME_PAGE_PROFILE_MAX', '4xl'),
            'settings' => env('PORTAL_THEME_PAGE_SETTINGS_MAX', '4xl'),
        ],
    ],

    'mobile_nav' => [
        'variant' => env('PORTAL_THEME_MOBILE_NAV_VARIANT', 'fab'),
        'fab_icon' => env('PORTAL_THEME_MOBILE_FAB_ICON', 'grid'),
        /*
         | Inertia page components where the mobile bottom bar is shown.
         | Detail / focused flows (receipt, payment, settings forms) stay off
         | so the document or task can use the full viewport — tab-bar pattern.
         */
        'visible_on_components' => [
            'portal/dashboard',
            'portal/deposits',
            'portal/deposits-history',
            'portal/upgrades',
            'portal/receipts',
            'portal/profile',
            'portal/notifications',
        ],
        'items' => [
            [
                'key' => 'home',
                'title' => 'Home',
                'url' => '/dashboard',
                'icon' => 'layout-grid',
                'placement' => 'bar-left',
            ],
            [
                'key' => 'deposits',
                'title' => 'Deposits',
                'url' => '/deposits',
                'icon' => 'wallet',
                'placement' => 'bar-left',
                'requires_member' => true,
            ],
            [
                'key' => 'profile',
                'title' => 'Profile',
                'url' => '/profile',
                'icon' => 'user',
                'placement' => 'bar-right',
                'requires_member' => true,
            ],
            [
                'key' => 'notifications',
                'title' => 'Notifications',
                'url' => '/notifications',
                'icon' => 'bell',
                'placement' => 'bar-right',
                'requires_member' => true,
            ],
            [
                'key' => 'upgrades',
                'title' => 'Upgrades',
                'url' => '/upgrades',
                'icon' => 'arrow-up-right',
                'placement' => 'menu',
                'tone' => 'green',
                'requires_member' => true,
            ],
            [
                'key' => 'receipts',
                'title' => 'Upgrade proofs',
                'url' => '/receipts',
                'icon' => 'file-up',
                'placement' => 'menu',
                'tone' => 'purple',
                'requires_member' => true,
                'feature_flag' => 'receipt_upload',
            ],
            [
                'key' => 'settings',
                'title' => 'Account settings',
                'url' => '/settings/profile',
                'icon' => 'settings',
                'placement' => 'menu',
                'tone' => 'gray',
            ],
        ],
    ],

    'dashboard' => [
        'hero' => [
            'balance_label' => env('PORTAL_THEME_HERO_BALANCE_LABEL', 'Available Balance'),
            'greeting_prefix' => env('PORTAL_THEME_HERO_GREETING_PREFIX', 'Welcome back'),
            'primary_cta' => [
                'label' => env('PORTAL_THEME_HERO_PRIMARY_CTA_LABEL', 'Deposit'),
                'href' => env('PORTAL_THEME_HERO_PRIMARY_CTA_HREF', '/deposits'),
            ],
            'secondary_cta' => [
                'label' => env('PORTAL_THEME_HERO_SECONDARY_CTA_LABEL', 'Upgrade'),
                'href' => env('PORTAL_THEME_HERO_SECONDARY_CTA_HREF', '/upgrades'),
            ],
        ],
        'stats' => [
            [
                'key' => 'wallet',
                'label' => 'Current Balance',
                'tone' => 'primary',
                'icon' => 'wallet',
            ],
            [
                'key' => 'tier',
                'label' => 'Membership',
                'tone' => 'green',
                'icon' => 'shield',
            ],
            [
                'key' => 'status',
                'label' => 'Status',
                'tone' => 'red',
                'icon' => 'sparkles',
            ],
            [
                'key' => 'notifications',
                'label' => 'Notifications',
                'tone' => 'purple',
                'icon' => 'bell',
            ],
        ],
        'quick_actions' => [
            [
                'key' => 'deposit',
                'label' => 'Deposit',
                'description' => 'Add funds to your wallet',
                'href' => '/deposits',
                'icon' => 'wallet',
                'tone' => 'primary',
                'requires_member' => true,
            ],
            [
                'key' => 'upgrade',
                'label' => 'Upgrade',
                'description' => 'Change membership tier',
                'href' => '/upgrades',
                'icon' => 'arrow-up-right',
                'tone' => 'green',
                'requires_member' => true,
            ],
            [
                'key' => 'receipts',
                'label' => 'Upgrade proofs',
                'description' => 'Upload upgrade payment proof',
                'href' => '/receipts',
                'icon' => 'file-up',
                'tone' => 'purple',
                'requires_member' => true,
                'feature_flag' => 'receipt_upload',
            ],
            [
                'key' => 'profile',
                'label' => 'Profile',
                'description' => 'Manage your account',
                'href' => '/profile',
                'icon' => 'user',
                'tone' => 'gray',
                'requires_member' => true,
            ],
        ],
        'quick_actions_title' => env('PORTAL_THEME_QUICK_ACTIONS_TITLE', 'What would you like to do today?'),
        'quick_actions_subtitle' => env('PORTAL_THEME_QUICK_ACTIONS_SUBTITLE', 'Choose from our popular actions below'),
    ],

];
