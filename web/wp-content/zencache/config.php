<?php

declare(strict_types=1);

return [
    'version' => '0.1.0',
    'enabled' => false,
    'diagnostics' => false,
    'ttl' => 300,
    'storage' => dirname(__DIR__, 3) . '/storage/zencache',
    'control_storage' => dirname(__DIR__, 3) . '/storage/zencache-control',
    'max_entry_size' => 2 * 1024 * 1024,
    'max_record_size' => 4 * 1024 * 1024,
    'allowed_hosts' => [
        'nutrition-site.ddev.site',
    ],
    'allowed_paths' => [
        '/',
    ],
    'allowed_methods' => [
        'GET',
    ],
    'allowed_cookies' => [
    'pll_language' => ['en'],
],
];
