<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Client rate limit
    |--------------------------------------------------------------------------
    |
    | Maximum number of requests a single client may make per minute against
    | routes guarded by the "client.throttle" middleware.
    |
    */

    'rate_limit_per_minute' => (int) env('CLIENT_RATE_LIMIT_PER_MINUTE', 60),

    /*
    |--------------------------------------------------------------------------
    | Event processing delay
    |--------------------------------------------------------------------------
    |
    | Artificial delay (in milliseconds) added inside the queued job that
    | processes incoming events, to simulate real processing load.
    |
    */

    'processing_delay_ms' => (int) env('EVENT_PROCESSING_DELAY_MS', 300),

];
