<?php

declare(strict_types=1);

return [
    'name' => 'Fluent Pace',
    'env' => 'local',
    'debug' => true,
    // Set to true on hosting once SSL is active (ignored on localhost/127.0.0.1)
    'force_https' => false,
    // Leave empty for auto-detection (works on http://localhost/fluent-pace and root domain)
    'base_url' => '',
    'timezone' => 'UTC',
    'session' => [
        'name' => 'fluent_pace_session',
        'lifetime' => 7200,
        'samesite' => 'Lax',
    ],
    // Optional Cloudflare Worker AI bridge (see cloudflare-worker/README.md)
    'ai_proxy_url' => 'fluent-pace-ai.mendozahsteven.workers.dev
',
    'ai_proxy_secret' => 'ManzanaNaranja2026!',
];
