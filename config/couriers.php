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
        'delhivery' => [
            'name' => 'Delhivery',
            'rate_path' => '/mock/delhivery/rates',
            'booking_path' => '/mock/delhivery/bookings',
        ],
        'bluedart' => [
            'name' => 'Blue Dart',
            'rate_path' => '/mock/bluedart/rates',
            'booking_path' => '/mock/bluedart/bookings',
        ],
        'dtdc' => [
            'name' => 'DTDC',
            'rate_path' => '/mock/dtdc/rates',
            'booking_path' => '/mock/dtdc/bookings',
        ],
        // Backward-compatibility aliases
        'courier-a' => [
            'name' => 'Delhivery',
            'rate_path' => '/mock/delhivery/rates',
            'booking_path' => '/mock/delhivery/bookings',
        ],
        'courier-b' => [
            'name' => 'Blue Dart',
            'rate_path' => '/mock/bluedart/rates',
            'booking_path' => '/mock/bluedart/bookings',
        ],
        'courier-c' => [
            'name' => 'DTDC',
            'rate_path' => '/mock/dtdc/rates',
            'booking_path' => '/mock/dtdc/bookings',
        ],
    ],
];
