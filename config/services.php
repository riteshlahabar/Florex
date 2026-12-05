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
         * Path to the Firebase service-account JSON. Firebase sends and checks
         * the OTP; the backend only VERIFIES the resulting ID token. The file
         * is a credential - it is gitignored and never committed.
         */
        'credentials' => env('FIREBASE_CREDENTIALS', storage_path('app/firebase/service-account.json')),

        /*
         * Checked against the token's `aud` claim. Without it, a perfectly
         * valid token from somebody else's Firebase project would be accepted.
         */
        'project_id' => env('FIREBASE_PROJECT_ID'),

        'fcm_server_key' => env('FCM_SERVER_KEY'),

        /*
         * Local development only: sign in with code 123456 and no Firebase
         * project. Honoured only when APP_ENV=local (LocalFakeFirebaseVerifier).
         */
        'local_fake' => (bool) env('FIREBASE_LOCAL_FAKE', false),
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
