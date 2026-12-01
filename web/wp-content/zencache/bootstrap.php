<?php

declare(strict_types=1);

namespace ZenCache;

if (PHP_SAPI === 'cli') {
    return;
}

$dependencies = [
    'config.php',
    'Request.php',
    'Response.php',
    'HeaderPolicy.php',
    'Entry.php',
    'Storage.php',
    'Invalidation.php',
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

$config = require __DIR__ . '/config.php';

if (!$config['enabled']) {
    return;
}

foreach ($dependencies as $dependency) {
    if ($dependency === 'config.php') {
        continue;
    }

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

$cache = new Cache(
    $config,
    $request,
    $storage,
    $invalidation
);

$cache->run();