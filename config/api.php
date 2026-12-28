<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Access tokens
    |--------------------------------------------------------------------------
    |
    | Sanctum tokens never expire by default, which is wrong for a mobile app -
    | a stolen token would be valid forever. Access tokens therefore carry an
    | expiry and the client rotates them through POST /auth/refresh.
    |
    */

    'token' => [
        'name' => env('API_TOKEN_NAME', 'florex-app'),
        'expiry_minutes' => (int) env('API_TOKEN_EXPIRY_MINUTES', 60 * 24 * 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Pagination
    |--------------------------------------------------------------------------
    |
    | `per_page` is capped server-side so a caller cannot ask for the whole
    | catalogue in one request.
    |
    */

    'pagination' => [
        'per_page' => 20,
        'max_per_page' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | App version gate
    |--------------------------------------------------------------------------
    |
    | GET /app/version answers from these so an outdated build can prompt an
    | update. Build numbers are a deploy concern, not editable content, which
    | is why they live here rather than in the settings table.
    |
    */

    'versions' => [
        'android' => [
            'minimum' => env('APP_MIN_VERSION_ANDROID', '1.0.0'),
            'latest' => env('APP_LATEST_VERSION_ANDROID', '1.0.0'),
            'store_url' => env('APP_STORE_URL_ANDROID'),
        ],
        'ios' => [
            'minimum' => env('APP_MIN_VERSION_IOS', '1.0.0'),
            'latest' => env('APP_LATEST_VERSION_IOS', '1.0.0'),
            'store_url' => env('APP_STORE_URL_IOS'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | App links
    |--------------------------------------------------------------------------
    |
    | What Android and iOS check before opening a link to this website in the
    | app, served under /.well-known (Content\Support\AppLinks). Public values,
    | never the signing key itself. Several fingerprints are separated by
    | commas: Google Play signs with its own key, not the upload key.
    |
    */

    'links' => [
        'app_id' => 'com.florex.customer',
        'android_sha256' => env('APP_LINK_ANDROID_SHA256'),
        'apple_team_id' => env('APP_LINK_APPLE_TEAM_ID'),
    ],

];
