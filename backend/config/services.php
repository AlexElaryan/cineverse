<?php

return [
    'video_stream' => [
        'driver' => env('VIDEO_STREAM_DRIVER', 'local'),
        'local_disk' => env('VIDEO_LOCAL_DISK', 'video-assets'),
        'local_max_upload_bytes' => (int) env('VIDEO_LOCAL_MAX_UPLOAD_BYTES', 21474836480),
        'local_allowed_mime_types' => array_filter(array_map(
            'trim',
            explode(',', (string) env(
                'VIDEO_LOCAL_ALLOWED_MIME_TYPES',
                'video/mp4,video/quicktime,video/webm,video/x-matroska,video/x-m4v,video/mpeg,video/ogg',
            )),
        )),
    ],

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

    'cloudflare' => [
        'stream' => [
            'account_id' => env('CLOUDFLARE_ACCOUNT_ID'),
            'api_token' => env('CLOUDFLARE_STREAM_API_TOKEN'),
            'customer_subdomain' => env('CLOUDFLARE_STREAM_CUSTOMER_SUBDOMAIN'),
            'webhook_secret' => env('CLOUDFLARE_STREAM_WEBHOOK_SECRET'),
            'max_upload_bytes' => (int) env('CLOUDFLARE_STREAM_MAX_UPLOAD_BYTES', 21474836480),
            'max_duration_seconds' => (int) env('CLOUDFLARE_STREAM_MAX_DURATION_SECONDS', 21600),
        ],
    ],

];
