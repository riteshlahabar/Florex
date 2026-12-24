<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'firebase' => [
        /*
         * Path to the Firebase service-account JSON, used for FCM push only -
         * Firebase no longer authenticates anyone (D4: FLOREX emails its own
         * one-time code). The file is a credential: it is gitignored and never
         * committed.
         */
        'credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),

        'project_id' => env('FIREBASE_PROJECT_ID'),

        'fcm_server_key' => env('FCM_SERVER_KEY'),
    ],

    'sms' => [
        /*
         * The SMS channel resolves its driver from here. `log` is the default
         * and the only one usable today: DLT/TRAI template registration is
         * still outstanding, so a real gateway cannot legally send yet.
         */
        'driver' => env('SMS_DRIVER', 'log'),
        'sender_id' => env('SMS_SENDER_ID'),
        'api_key' => env('SMS_API_KEY'),
        'endpoint' => env('SMS_ENDPOINT'),
    ],

    'razorpay' => [
        /*
         * Real online payment is offered only when this is true AND the keys
         * are set. RazorpayConfig is the only code that reads this block.
         */
        'enabled' => (bool) env('RAZORPAY_ENABLED', false),

        /*
         * Until the keys arrive (D23): orders are confirmed at once with a
         * test payment and NO MONEY IS TAKEN. Must be false for real
         * customers; ignored when the key is a live one.
         */
        'bypass' => (bool) env('RAZORPAY_BYPASS', false),

        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),

        /*
         * Separate from the API secret - the webhook signature is computed
         * with this one. A client-reported "payment success" is never trusted,
         * so verifying against these values is the whole of business rule 3.
         */
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
    ],

];
