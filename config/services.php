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

    'printlet' => [
        'base_url' => env('PRINTLET_BASE_URL', 'https://printleteg.com/api/integrations/v1'),
        'api_key' => env('PRINTLET_API_KEY', 'prnt_test_default_key'),
        'webhook_secret' => env('PRINTLET_WEBHOOK_SECRET', ''),
    ],

    'instapay' => [
        'handle' => env('INSTAPAY_HANDLE', 'quirka@instapay'),
        'phone' => env('INSTAPAY_PHONE', '+20 100 000 0000'),
        'account_name' => env('INSTAPAY_ACCOUNT_NAME', 'Quirka Art Prints'),
        'payment_url' => env('INSTAPAY_PAYMENT_URL', 'https://ipn.eg/'),
    ],

];
