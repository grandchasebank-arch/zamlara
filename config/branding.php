<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default brand mark
    |--------------------------------------------------------------------------
    |
    | Used when Settings has no uploaded logo_url. Iconify name drives the
    | portal UI; the public SVG path is used for mail, PDF, and <img> tags.
    |
    */

    'default_icon' => env('BRAND_DEFAULT_ICON', 'simple-icons:spacex'),

    'default_logo' => env('BRAND_DEFAULT_LOGO', '/branding/default-mark.svg'),

];
