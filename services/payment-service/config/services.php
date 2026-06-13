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

    'course-service' => [
        'url' => env('COURSE_SERVICE_URL', 'http://course-service:8080'),
    ],

    'contest-service' => [
        'url' => env('CONTEST_SERVICE_URL', 'http://contest-service:8080'),
    ],

    'internal' => [
        'token' => env('INTERNAL_SERVICE_TOKEN'),
    ],

    'cmi' => [
        'client_id' => env('CMI_CLIENT_ID'),
        'store_key' => env('CMI_STORE_KEY'),
        'gateway_url' => env('CMI_GATEWAY_URL', 'https://testpayment.cmi.co.ma/fim/est3Dgate'),
        'ok_url' => env('CMI_OK_URL'),
        'fail_url' => env('CMI_FAIL_URL'),
        'shop_url' => env('CMI_SHOP_URL'),
        'callback_url' => env('CMI_CALLBACK_URL'),
        'store_type' => env('CMI_STORE_TYPE', '3D_PAY_HOSTING'),
        'hash_algorithm' => env('CMI_HASH_ALGORITHM', 'ver3'),
        'encoding' => env('CMI_ENCODING', 'UTF-8'),
    ],

];
