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

    'payment' => [
        'active_gateway' => env('PAYMENT_GATEWAY', 'tinopay'),
        'preflight_check' => filter_var(env('PAYMENT_PREFLIGHT_CHECK', true), FILTER_VALIDATE_BOOL),
        'maintenance_mode' => filter_var(env('PAYMENT_MAINTENANCE_MODE', env('TINOPAY_MAINTENANCE_MODE', false)), FILTER_VALIDATE_BOOL),
        'maintenance_message' => env('PAYMENT_MAINTENANCE_MESSAGE', env('TINOPAY_MAINTENANCE_MESSAGE', '')),
    ],

    'sepay' => [
        'webhook_secret' => env('SEPAY_WEBHOOK_SECRET'),
        'api_token' => env('SEPAY_API_TOKEN'),
        'api_base_url' => rtrim((string) env('SEPAY_API_BASE_URL', 'https://userapi.sepay.vn/v2'), '/'),
        'bank_code' => env('SEPAY_BANK_CODE'),
        'bank_name' => env('SEPAY_BANK_NAME'),
        'bank_account' => env('SEPAY_BANK_ACCOUNT'),
        'bank_account_name' => env('SEPAY_BANK_ACCOUNT_NAME'),
        'qr_template' => env('SEPAY_QR_TEMPLATE', 'compact2'),
        'monthly_quota' => (int) env('SEPAY_MONTHLY_QUOTA', 0),
        'maintenance_mode' => filter_var(env('SEPAY_MAINTENANCE_MODE', false), FILTER_VALIDATE_BOOL),
        'maintenance_message' => env('SEPAY_MAINTENANCE_MESSAGE', ''),
    ],

    'tinopay' => [
        'webhook_secret' => env('TINOPAY_WEBHOOK_SECRET'),
        'api_token' => env('TINOPAY_API_TOKEN'),
        'api_base_url' => rtrim((string) env('TINOPAY_API_BASE_URL', 'https://api.tino.vn'), '/'),
        'service_id' => env('TINOPAY_SERVICE_ID'),
        'bank_code' => env('TINOPAY_BANK_CODE'),
        'bank_name' => env('TINOPAY_BANK_NAME'),
        'bank_account' => env('TINOPAY_BANK_ACCOUNT'),
        'virtual_account' => env('TINOPAY_VIRTUAL_ACCOUNT'),
        'bank_account_name' => env('TINOPAY_BANK_ACCOUNT_NAME'),
        'shop_name' => env('TINOPAY_SHOP_NAME', 'Hộ kinh doanh Thiệp cưới online Mây Hẹn'),
        'qr_template' => env('TINOPAY_QR_TEMPLATE', 'compact'),
        'monthly_quota' => (int) env('TINOPAY_MONTHLY_QUOTA', 0),
        'maintenance_mode' => filter_var(env('TINOPAY_MAINTENANCE_MODE', false), FILTER_VALIDATE_BOOL),
        'maintenance_message' => env('TINOPAY_MAINTENANCE_MESSAGE', ''),
    ],

    'turnstile' => [
        'enabled' => env('TURNSTILE_ENABLED'),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'preflight_enabled' => filter_var(env('TURNSTILE_PREFLIGHT_ENABLED', true), FILTER_VALIDATE_BOOL),
        'bypass_ttl_seconds' => (int) env('TURNSTILE_BYPASS_TTL_SECONDS', 900),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'curated_ai' => [
        'api_key' => env('CURATED_AI_KEY', env('GEMINI_API_KEY', env('OPENAI_API_KEY'))),
        'provider' => env('CURATED_AI_PROVIDER', 'gemini'),
        'timeout' => 300,
    ],

    'ninerouter' => [
        'enabled' => filter_var(env('NINEROUTER_ENABLED', true), FILTER_VALIDATE_BOOL),
        'base_url' => rtrim((string) env('NINEROUTER_BASE_URL', 'http://localhost:20128/v1'), '/'),
        'api_key' => (string) env('NINEROUTER_API_KEY', ''),
        'model' => (string) env('NINEROUTER_MODEL', ''),
        'reviewer_model' => (string) env('NINEROUTER_REVIEWER_MODEL', env('NINEROUTER_MODEL', '')),
        'timeout' => (int) env('NINEROUTER_TIMEOUT', 300),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'tinymce' => [
        'key' => env('APP_KEY_TINYMCE'),
    ],

];
