<?php

declare(strict_types=1);

namespace ZenCache;
if (PHP_SAPI === 'cli') {
    return;
}

require_once __DIR__ . '/Request.php';
require_once __DIR__ . '/Response.php';
require_once __DIR__ . '/HeaderPolicy.php';
require_once __DIR__ . '/Entry.php';
require_once __DIR__ . '/Storage.php';
require_once __DIR__ . '/Invalidation.php';
require_once __DIR__ . '/Cache.php';

$config = require __DIR__ . '/config.php';

if (!$config['enabled']) {
    return;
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