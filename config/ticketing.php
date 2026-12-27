<?php

return [
    'demo_enabled' => env('TICKETING_DEMO_ENABLED', false),

    'reservations_enabled' => env('TICKETING_RESERVATIONS_ENABLED', false),

    'reservation_test_emails' => array_filter(
        array_map(
            fn ($email) => strtolower(trim($email)),
            explode(',', env('TICKETING_RESERVATION_TEST_EMAILS', ''))
        )
    ),

    'admin_emails' => array_filter(
        array_map(
            fn ($email) => strtolower(trim($email)),
            explode(',', env('TICKETING_ADMIN_EMAILS', ''))
        )
    ),
];