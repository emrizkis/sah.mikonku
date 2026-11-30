<?php

declare(strict_types=1);

return [
    'domains' => [
        'admin' => env('ADMIN_DOMAIN', 'mikonku.localhost'),
        'invitation' => env('INVITATION_DOMAIN', 'sah.mikonku.localhost'),
    ],

    'scheme' => env('APP_SCHEME', 'http'),

    'port' => env('APP_PORT', ''),

    'uploads' => [
        'disk' => env('WEDDING_UPLOAD_DISK', 'public'),
        'max_image_kb' => 5120,   // 5 MB
        'max_audio_kb' => 15360,  // 15 MB
    ],

    'defaults' => [
        'primary_color' => '#5d6d53',
        'accent_color' => '#d4af37',
        'background_color' => '#e9ece6',
        'text_color' => '#333333',
    ],
];
