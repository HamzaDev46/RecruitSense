<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'brevo' => [
        'key' => env('BREVO_API_KEY'),
    ],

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

    'ai' => [
        'url' => env('AI_URL', env('FLASK_URL', 'http://127.0.0.1:5000')),
        'secret' => env('AI_SERVICE_SECRET'),
    ],

    'flask' => [
        'url' => env('FLASK_URL', env('AI_URL', 'http://127.0.0.1:5000')),
    ],

    'frontend' => [
        'url' => env('FRONTEND_URL', 'https://recruit-sense-oyqm.vercel.app'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID', '658382350534-sk01tco3qjc09ra742futf45afck1b62.apps.googleusercontent.com'),
        'android_client_id' => env('GOOGLE_ANDROID_CLIENT_ID', '658382350534-p4d5bqi4t6ll5eot0adkcvau66sih206.apps.googleusercontent.com'),
        'allowed_client_ids' => array_values(array_filter([
            env('GOOGLE_CLIENT_ID', '658382350534-sk01tco3qjc09ra742futf45afck1b62.apps.googleusercontent.com'),
            env('GOOGLE_ANDROID_CLIENT_ID', '658382350534-p4d5bqi4t6ll5eot0adkcvau66sih206.apps.googleusercontent.com'),
        ])),
    ],
];
