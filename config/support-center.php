<?php

return [
    'table_prefix' => 'support_',
    'route' => [
        'enabled' => true,
        'prefix' => 'support/api',
        'middleware' => ['api'],
    ],
    'guest_access' => [
        'token_ttl_minutes' => 60 * 24 * 7,
        'allow_guest_tickets' => true,
    ],
    'attachments' => [
        'disk' => env('SUPPORT_CENTER_DISK', 'private'),
        'max_kilobytes' => 10240,
        'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'txt', 'doc', 'docx'],
    ],
    'chat' => [
        'broadcast' => true,
        'typing_events' => false,
    ],
    'statuses' => ['open', 'in_progress', 'waiting_for_customer', 'resolved', 'closed'],
    'priorities' => ['low', 'normal', 'high', 'urgent'],
];
