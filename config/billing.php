<?php

declare(strict_types=1);

return [
    'driver' => env('BILLING_DRIVER', 'simulated'),
    'igv_rate' => env('BILLING_IGV_RATE', 18),
    'credentials' => [
        'ruc' => env('BILLING_RUC', ''),
        'username' => env('BILLING_USERNAME', ''),
        'password' => env('BILLING_PASSWORD', ''),
        'endpoint' => env('BILLING_ENDPOINT', ''),
    ],
];
