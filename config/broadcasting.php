<?php

/*
 * config/broadcasting.php (levels 80-82) - where broadcast events go.
 * BROADCAST_CONNECTION=reverb sends them to your own Reverb server; "log"
 * writes them to storage/logs instead (handy to SEE an event without Reverb),
 * and "null" drops them (tests). The reverb connection below is what
 * `php artisan reverb:install` adds; it is committed so pull stays simple.
 */

return [
    'default' => env('BROADCAST_CONNECTION', 'null'),

    'connections' => [
        'reverb' => [
            'driver' => 'reverb',
            'key' => env('REVERB_APP_KEY'),
            'secret' => env('REVERB_APP_SECRET'),
            'app_id' => env('REVERB_APP_ID'),
            'options' => [
                'host' => env('REVERB_HOST'),
                'port' => env('REVERB_PORT', 443),
                'scheme' => env('REVERB_SCHEME', 'https'),
                'useTLS' => env('REVERB_SCHEME', 'https') === 'https',
            ],
            'client_options' => [],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],
    ],
];
