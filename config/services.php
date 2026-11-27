<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_CHANNEL'),
        ],
    ],

    // Tukang Nagih: gateway WhatsApp ('fonnte' atau 'waha')
    'whatsapp' => [
        'driver'  => env('WA_DRIVER', 'fonnte'),
        'url'     => env('WA_API_URL', 'https://api.fonnte.com/send'),
        'token'   => env('WA_API_TOKEN'),
        'session' => env('WA_SESSION', 'default'),
    ],

    // AI Receipt Scanner (Google AI Studio)
    'gemini' => [
        'key'   => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash'),
    ],

];
