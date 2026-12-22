<?php

declare(strict_types=1);

return [
    'vapid' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:soporte@aulacore.pe'),
    ],
    'enabled' => (bool) (env('VAPID_PUBLIC_KEY') && env('VAPID_PRIVATE_KEY')),
];
