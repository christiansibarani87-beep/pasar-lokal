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

    'whatsapp' => [
        'version' => env('WHATSAPP_GRAPH_VERSION', 'v26.0'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'token' => env('WHATSAPP_ACCESS_TOKEN'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'admin_number' => env('WHATSAPP_ADMIN_NUMBER'),
        'allow_freeform' => env('WHATSAPP_ALLOW_FREEFORM', true),
        'template_language' => env('WHATSAPP_TEMPLATE_LANGUAGE', 'id'),
        'templates' => [
            'order_buyer' => env('WHATSAPP_TEMPLATE_ORDER_BUYER', 'pasarlokal_order_confirmation'),
            'order_seller' => env('WHATSAPP_TEMPLATE_ORDER_SELLER', 'pasarlokal_new_order'),
            'status_update' => env('WHATSAPP_TEMPLATE_STATUS_UPDATE', 'pasarlokal_order_status'),
        ],
    ],

    'biteship' => [
        'api_key' => env('BITESHIP_API_KEY'),
        'base_url' => env('BITESHIP_BASE_URL', 'https://api.biteship.com/v1'),
        'couriers' => env('BITESHIP_COURIERS', 'jne,sicepat,jnt,anteraja'),
        // Isi sama dengan "Headers Signature Key/Secret" pada pengaturan webhook di dashboard Biteship.
        'webhook_header' => env('BITESHIP_WEBHOOK_HEADER', 'X-Biteship-Signature'),
        'webhook_secret' => env('BITESHIP_WEBHOOK_SECRET'),
    ],

    'openrouteservice' => [
        'api_key' => env('ORS_API_KEY'),
        'base_url' => env('ORS_BASE_URL', 'https://api.openrouteservice.org'),
        'country' => env('ORS_COUNTRY', 'ID'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // Kosongkan agar otomatis memakai {APP_URL}/auth/google/callback
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'google_maps' => [
        'browser_key' => env('GOOGLE_MAPS_BROWSER_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],
    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
        'is_sanitized' => (bool) env('MIDTRANS_IS_SANITIZED', true),
        'is_3ds' => (bool) env('MIDTRANS_IS_3DS', true),
        'expiry_minutes' => (int) env('MIDTRANS_EXPIRY_MINUTES', 1440),
    ],

    'rajaongkir' => [
        'api_key' => env('RAJAONGKIR_API_KEY'),
        'base_url' => env('RAJAONGKIR_BASE_URL', 'https://rajaongkir.komerce.id/api/v1'),
        'couriers' => env('RAJAONGKIR_COURIERS', 'jne:sicepat:jnt:anteraja'),
    ],

    'wilayah' => [
        'url' => env('WILAYAH_INDONESIA_API_URL', 'https://wilayah.id/api'),
    ],


];
