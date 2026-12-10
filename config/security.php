<?php

return [
    'force_https' => (bool) env('SECURITY_FORCE_HTTPS', false),

    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', ''))))),

    'trust_cloudflare' => (bool) env('SECURITY_TRUST_CLOUDFLARE', false),

    'cloudflare_ranges' => [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
        '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ],

    'session' => [
        'absolute_minutes' => (int) env('SESSION_ABSOLUTE_LIFETIME', 1440),
        'bind_ip' => (bool) env('SECURITY_BIND_SESSION_IP', false),
    ],

    'page_token_minutes' => 480,

    'login' => [
        'attempts_per_client' => 5,
        'attempts_per_username' => 15,
        'lockout_seconds' => 900,
    ],

    'join' => [
        'failed_codes_per_client' => 60,
        'window_seconds' => 600,
    ],

    'limits' => [
        'data_per_minute' => 240,
        'join_per_minute' => 600,
        'open_rooms_per_minute' => 3000,
        'exports_per_hour' => 20,
    ],
];
