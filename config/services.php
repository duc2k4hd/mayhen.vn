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

    'sepay' => [
        'webhook_secret' => env('SEPAY_WEBHOOK_SECRET'),
        'api_token' => env('SEPAY_API_TOKEN'),
        'api_base_url' => rtrim((string) env('SEPAY_API_BASE_URL', 'https://my.sepay.vn/userapi'), '/'),
        'bank_code' => env('SEPAY_BANK_CODE'),
        'bank_name' => env('SEPAY_BANK_NAME'),
        'bank_account' => env('SEPAY_BANK_ACCOUNT'),
        'bank_account_name' => env('SEPAY_BANK_ACCOUNT_NAME'),
        'qr_template' => env('SEPAY_QR_TEMPLATE', 'compact2'),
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
        'timeout' => 5,
    ],

    'ninerouter' => [
        'enabled' => filter_var(env('NINEROUTER_ENABLED', true), FILTER_VALIDATE_BOOL),
        'base_url' => rtrim((string) env('NINEROUTER_BASE_URL', 'http://localhost:20128/v1'), '/'),
        'api_key' => (string) env('NINEROUTER_API_KEY', ''),
        'model' => (string) env('NINEROUTER_MODEL', ''),
        'reviewer_model' => (string) env('NINEROUTER_REVIEWER_MODEL', env('NINEROUTER_MODEL', '')),
        'timeout' => (int) env('NINEROUTER_TIMEOUT', 20),
    ],

    'video_worker' => [
        'enabled' => filter_var(env('VIDEO_WORKER_ENABLED', true), FILTER_VALIDATE_BOOL),
        'url' => rtrim((string) env('VIDEO_WORKER_URL', 'http://127.0.0.1:8787'), '/'),
        'secret' => (string) env('VIDEO_WORKER_SECRET', ''),
        // Địa chỉ Laravel mà worker truy cập được (trang render, âm nhạc, callback). Mặc định APP_URL.
        'app_url' => rtrim((string) (env('VIDEO_WORKER_APP_URL') ?: env('APP_URL', 'http://localhost')), '/'),
        'max_active_global' => (int) env('VIDEO_RENDER_MAX_ACTIVE', 4),
        'max_active_per_user' => (int) env('VIDEO_RENDER_MAX_ACTIVE_PER_USER', 1),
        'daily_limit_per_user' => (int) env('VIDEO_RENDER_DAILY_LIMIT', 10),
        'file_ttl_days' => (int) env('VIDEO_RENDER_FILE_TTL_DAYS', 7),
        // Đổi giá trị này khi sửa engine/theme/CSS để vô hiệu hoá cache video cũ.
        'engine_version' => 'slideshow-engine-2026-11-30.1',
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

];
