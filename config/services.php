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
        'base_url' => env('PRINTLET_API_BASE_URL', env('PRINTLET_BASE_URL', 'https://printleteg.com/api/integrations/v1')),
        'api_key' => env('PRINTLET_API_KEY'),
        'webhook_secret' => env('PRINTLET_WEBHOOK_SECRET', ''),

        // Seconds. Printlet's catalog endpoints can take 5-20 s, so the defaults are generous.
        'connect_timeout' => (int) env('PRINTLET_CONNECT_TIMEOUT', 15),
        'timeout' => (int) env('PRINTLET_TIMEOUT', 60),

        // A prnt_live_ key is refused unless this is true (see docs/PRINTLET.md).
        'allow_live' => (bool) env('PRINTLET_ALLOW_LIVE', false),

        // Market the storefront sells into (matched against catalog countries).
        'country_code' => env('PRINTLET_COUNTRY_CODE', 'EG'),

        // Require a Printlet-validated (ready) artwork before a design can be sold.
        'require_ready_artwork' => (bool) env('PRINTLET_REQUIRE_READY_ARTWORK', false),

        // Webhook signing per the spec's webhooks.event section (see WebhookVerifier).
        'webhook' => [
            'signature_header' => env('PRINTLET_WEBHOOK_SIGNATURE_HEADER', 'Printlet-Signature'),
            'timestamp_header' => env('PRINTLET_WEBHOOK_TIMESTAMP_HEADER', 'Printlet-Timestamp'),
            'tolerance_seconds' => (int) env('PRINTLET_WEBHOOK_TOLERANCE', 300),
        ],
    ],

    'whatsapp' => [
        // WhatsApp Cloud API (Meta). Used only for COD phone verification codes.
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        // Approved "authentication" template with a copy-code button.
        'verification_template' => env('WHATSAPP_VERIFICATION_TEMPLATE'),
        'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'ar'),
        'api_version' => env('WHATSAPP_API_VERSION', 'v21.0'),
        'base_url' => env('WHATSAPP_API_BASE_URL', 'https://graph.facebook.com'),
    ],

    'instapay' => [
        'handle' => env('INSTAPAY_HANDLE', 'quirka@instapay'),
        'phone' => env('INSTAPAY_PHONE', '+20 100 000 0000'),
        'account_name' => env('INSTAPAY_ACCOUNT_NAME', 'Quirka Art Prints'),
        'payment_url' => env('INSTAPAY_PAYMENT_URL', 'https://ipn.eg/'),
    ],

];
