<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default brand mark
    |--------------------------------------------------------------------------
    |
    | Used when Settings has no uploaded logo_url. The public SVG path is the
    | single source for portal UI, mail, PDF, boot loader, and <img> tags.
    | Replace public/branding/default-mark.svg to change the default logo.
    |
    */

    'default_icon' => env('BRAND_DEFAULT_ICON', 'simple-icons:spacex'),

    'default_logo' => env('BRAND_DEFAULT_LOGO', '/branding/default-mark.svg'),

];
