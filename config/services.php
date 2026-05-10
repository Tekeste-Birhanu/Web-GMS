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

    'chapa' => [
        'public_key' => env('CHAPA_PUBLIC_KEY'),
        'secret_key' => env('CHAPA_SECRET_KEY'),
        'webhook_secret' => env('CHAPA_WEBHOOK_SECRET'),
        'base_url' => env('CHAPA_BASE_URL', 'https://api.chapa.co/v1'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'garage_payments' => [
        'customer_methods' => [
            'cbe_bank_transfer' => [
                'label' => 'Commercial Bank of Ethiopia (CBE)',
                'type' => 'Bank transfer',
                'account_name' => env('PAYMENT_CBE_ACCOUNT_NAME', 'Keneriya Tesfaleul'),
                'account_number' => env('PAYMENT_CBE_ACCOUNT_NUMBER', '1000527308864'),
                'icon' => 'bank',
            ],
            'telebirr' => [
                'label' => 'Telebirr',
                'type' => 'Mobile money',
                'account_name' => env('PAYMENT_TELEBIRR_ACCOUNT_NAME', 'Keneriya Tesfaleul'),
                'account_number' => env('PAYMENT_TELEBIRR_PHONE', '0965245553'),
                'icon' => 'phone',
            ],
            'abyssinia_bank_transfer' => [
                'label' => 'Bank of Abyssinia',
                'type' => 'Bank transfer',
                'account_name' => env('PAYMENT_ABYSSINIA_ACCOUNT_NAME', 'Keneriya Tesfaleul'),
                'account_number' => env('PAYMENT_ABYSSINIA_ACCOUNT_NUMBER', '182659356'),
                'icon' => 'bank',
            ],
            'other_bank_transfer' => [
                'label' => 'Other Bank',
                'type' => 'Bank transfer',
                'account_name' => null,
                'account_number' => null,
            ],
            'other' => [
                'label' => 'Other',
                'type' => 'Other payment',
                'account_name' => null,
                'account_number' => null,
            ],
        ],
    ],

];
