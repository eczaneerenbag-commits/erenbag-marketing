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

    // Google İşletme Profili bağlantısı (OAuth). Google Cloud Console > OAuth istemcisi.
    // GOOGLE_SURUCU=sahte: API onayı gelene kadar örnek verilerle çalışır (canlıda kullanılmaz).
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/panel/google/donus'),
        'surucu' => env('GOOGLE_SURUCU', 'sahte'),
    ],

    // Yanıt taslakları: YAPAY_ZEKA_SURUCU=claude | sablon (anahtar yoksa şablon)
    'yapay_zeka' => [
        'surucu' => env('YAPAY_ZEKA_SURUCU', 'sablon'),
        'anthropic_anahtar' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-5-5'),
        'zaman_asimi' => (int) env('ANTHROPIC_ZAMAN_ASIMI', 30),
    ],

];
