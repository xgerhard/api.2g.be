<?php

use App\Exceptions\SentryScrubber;

return [

    // Empty turns Sentry off.
    'dsn' => env('SENTRY_LARAVEL_DSN'),

    'data_collection' => [
        'user_info' => false,
        'cookies' => ['mode' => 'off'],
        'http_headers' => ['mode' => 'off'],
        'http_bodies' => [],
        // Values of other parameters are filtered.
        'url_query_params' => ['mode' => 'allowList', 'terms' => ['format', 'timezone', 'notext', 'exclude']],
        'database_query_data' => false,
        'stack_frame_variables' => false,
    ],

    // Tokens can also be in error messages, logs and url paths.
    'before_send' => [SentryScrubber::class, 'scrub'],

];
