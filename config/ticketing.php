<?php

return [
    'demo_enabled' => env('TICKETING_DEMO_ENABLED', false),

    'admin_emails' => array_filter(
        array_map(
            fn ($email) => strtolower(trim($email)),
            explode(',', env('TICKETING_ADMIN_EMAILS', ''))
        )
    ),
];