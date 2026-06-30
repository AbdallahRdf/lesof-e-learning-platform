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

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'user-service' => [
        'url' => env('USER_SERVICE_URL', 'http://user-service:8080'),
    ],

    'auth-service' => [
        'url' => env('AUTH_SERVICE_URL', 'http://auth-service:8080'),
    ],

    'course-service' => [
        'url' => env('COURSE_SERVICE_URL', 'http://course-service:8080')
    ],

    'contest-service' => [
        'url' => env('CONTEST_SERVICE_URL', 'http://contest-service:8080')
    ],

    'payment-service' => [
        'url' => env('PAYMENT_SERVICE_URL', 'http://payment-service:8080')
    ],

    'rate_limits' => [
        'auth' => env('API_RATE_LIMIT_AUTH', 10),
        'protected' => env('API_RATE_LIMIT_PROTECTED', 100),
        'public' => env('API_RATE_LIMIT_PUBLIC', 60),
    ],
];
