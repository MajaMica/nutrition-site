<?php

declare(strict_types=1);

namespace ZenCache;

if (PHP_SAPI === 'cli') {
    return;
}

$configPath = __DIR__ . '/config.php';

if (!is_file($configPath) || !is_readable($configPath)) {
    throw new \RuntimeException('Configuration unavailable');
}

$config = require $configPath;

if (!$config['enabled']) {
    return;
}

$dependencies = [
    'Request.php',
    'Response.php',
    'HeaderPolicy.php',
    'Entry.php',
    'Storage.php',
    'Invalidation.php',
    'CircuitBreaker.php',
    'Diagnostics.php',
    'Cache.php',
];

foreach ($dependencies as $dependency) {
    $path = __DIR__ . '/' . $dependency;

    if (!is_file($path) || !is_readable($path)) {
        throw new \RuntimeException(
            'Missing or unreadable dependency: ' . $dependency
        );
    }
}

require_once __DIR__ . '/Diagnostics.php';

$diagnostics = new Diagnostics(
    (bool) ($config['diagnostics'] ?? false)
);

$diagnostics->start('total');
$diagnostics->start('bootstrap');

foreach ($dependencies as $dependency) {
    require_once __DIR__ . '/' . $dependency;
}

$request = new Request(
    $config,
    $_SERVER,
    $_COOKIE
);

$storage = new Storage(
    $config['storage'],
    $config['ttl'],
    $config['max_record_size']
);

$invalidation = new Invalidation(
    $config['storage']
);

$breaker = new CircuitBreaker(
    $config['control_storage']
);

$cache = new Cache(
    $config,
    $request,
    $storage,
    $invalidation,
    $breaker,
    $diagnostics
);

$diagnostics->stop('bootstrap');

$cache->run();