<?php

declare(strict_types=1);

return [
    'enabled' => (bool) env('ANALYTICS_ENABLED', false),
    'geolocation_provider' => env('ANALYTICS_GEOLOCATION_PROVIDER', 'none'),
    'cloudflare_secret' => env('ANALYTICS_CLOUDFLARE_SECRET'),
    'cloudflare_direct_peer' => (bool) env('ANALYTICS_CLOUDFLARE_DIRECT_PEER', false),
    'session_minutes' => 30,
    'visitor_days' => 365,
    'flush_seconds' => 15,
    'batch_size' => 20,
    'heartbeat_seconds' => 60,
    'retention_days' => 90,
    'exclude_admins' => true,
    'exclude_bots' => true,
];
