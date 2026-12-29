<?php

use App\Exceptions\SentryScrubber;

// Only what differs from the defaults of the package: errors only, no tracing or logs.
return [

    // Empty turns Sentry off.
    'dsn' => env('SENTRY_LARAVEL_DSN'),

    'traces_sample_rate' => null,
    'enable_logs' => false,
    'send_default_pii' => false,
    'max_request_body_size' => 'none',

    'before_send' => [SentryScrubber::class, 'scrub'],

];
