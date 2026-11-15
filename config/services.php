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

    // Pembayaran (TRD 7). Kosongkan secret_key untuk memakai pembayaran simulasi lokal.
    // callback_token = "Webhook verification token" di dashboard Xendit (Settings → Webhooks).
    // platform = true setelah xenPlatform aktif: tagihan dibuat atas nama sub-akun pemilik (header for-user-id).
    // Selama false, semua pembayaran masuk ke akun Seatap sendiri — cocok untuk mencoba Test Mode.
    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY'),
        'callback_token' => env('XENDIT_CALLBACK_TOKEN'),
        'base_url' => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
        'platform' => (bool) env('XENDIT_PLATFORM', false),
        'account_type' => env('XENDIT_ACCOUNT_TYPE', 'MANAGED'),
        'split_rule_id' => env('XENDIT_SPLIT_RULE_ID'),
    ],

    // Pencarian alamat Google Maps untuk pemilik kos (Places). Kunci ini tampil di browser, jadi WAJIB dibatasi ke
    // domain Seatap dan ke Places API di Google Cloud Console. Kosong = formulir memakai input manual.
    'google_maps' => [
        'key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    // Mencari titik peta dari teks alamat (OpenStreetMap). Hanya teks alamat kos yang dikirim.
    'nominatim' => [
        'url' => env('NOMINATIM_URL', 'https://nominatim.openstreetmap.org'),
    ],

    // Saran dan pencarian lokasi umum (jalan, stasiun, mal, kelurahan, kota) untuk pencarian kos. Berbasis OpenStreetMap
    // (Photon), selaras dengan peta Seatap. Instance publik hanya untuk pemakaian ringan: produksi sebaiknya memakai
    // Photon sendiri atau layanan OSM berbayar lewat PLACE_SEARCH_URL.
    'place_search' => [
        'enabled' => env('PLACE_SEARCH_ENABLED', true),
        'url' => env('PLACE_SEARCH_URL', 'https://photon.komoot.io/api'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

    'whatsapp' => [
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'webhook_verify_token' => env('WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
    ],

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

];
