<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Courier API Configuration
    |--------------------------------------------------------------------------
    |
    | Defines endpoints, timeout, and retry policy for multi-carrier integration.
    |
    */
    'base_url' => env('COURIER_MOCK_BASE_URL', env('APP_URL', 'http://127.0.0.1:8000')),
    'timeout' => (int) env('COURIER_TIMEOUT_SECONDS', 6),
    'retries' => (int) env('COURIER_RETRIES', 2),
    'retry_backoff_ms' => (int) env('COURIER_RETRY_BACKOFF_MS', 100),

    'couriers' => [
        'courier-a' => [
            'name' => 'Courier A',
            'rate_path' => '/mock/courier-a/rates',
            'booking_path' => '/mock/courier-a/bookings',
        ],
        'courier-b' => [
            'name' => 'FastTrack B',
            'rate_path' => '/mock/courier-b/rates',
            'booking_path' => '/mock/courier-b/bookings',
        ],
        'courier-c' => [
            'name' => 'Courier C Prime',
            'rate_path' => '/mock/courier-c/rates',
            'booking_path' => '/mock/courier-c/bookings',
        ],
    ],
];
