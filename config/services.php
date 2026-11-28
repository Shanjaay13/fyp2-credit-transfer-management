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

    'study_plan' => ['app_url' => env('STUDY_PLAN_SYSTEM_URL')],

    'alo' => ['app_url' => env('ALO_SYSTEM_URL')],

    'plo' => [
        'source' => env('PLO_SOURCE', 'database'),
        'app_url' => env('PLO_SYSTEM_URL', 'http://127.0.0.1:8001'),
        'url' => env('PLO_API_URL'),
        'token' => env('PLO_API_TOKEN'),
    ],

];
