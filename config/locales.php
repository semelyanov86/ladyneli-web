<?php

declare(strict_types=1);

return [
    'default' => env('SITE_DEFAULT_LOCALE', 'ru'),

    'fallback' => env('SITE_FALLBACK_LOCALE', 'ru'),

    'supported' => [
        'ru',
        'en',
        'de',
        'tr',
        'ka',
        'he',
        'ar',
    ],
];
