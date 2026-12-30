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

    'central_hub' => [
        'url' => env('CENTRAL_INTEGRATION_HUB_URL'),
        'key' => env('CENTRAL_INTEGRATION_HUB_KEY'),
        'system_code' => env('CENTRAL_INTEGRATION_SYSTEM', 'rentaldnd'),
    ],

    'stock_integration' => [
        'system' => env('STOCK_INTEGRATION_SYSTEM', 'rental'),
        'shared_secret' => env('STOCK_INTEGRATION_SHARED_SECRET'),
        'penjualan_url' => env('PENJUALAN_APP_URL'),
        'penjualan_token' => env('PENJUALAN_APP_INTEGRATION_TOKEN'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
