<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/web/wp-content/zencache/Storage.php';

use ZenCache\Storage;

function check(bool $condition, string $name): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $name);
    }

    echo 'PASS: ' . $name . PHP_EOL;
}

$directory = sys_get_temp_dir() . '/zencache-test-' . bin2hex(random_bytes(8));

if (!mkdir($directory, 0700)) {
    throw new RuntimeException('Cannot create test directory');
}

$storage = new Storage($directory, 300, 1024);
$key = $storage->key('https://example.com/');
$html = '<html><body>ZenCache</body></html>';

$lock = null;
$secondLock = null;

try {
    check($storage->isAvailable(), 'Storage available');

    check(strlen($key) === 64, 'SHA-256 key');

    check($storage->read($key) === null, 'Cache miss');

    check($storage->write($key, $html), 'Atomic write');

    check($storage->read($key) === $html, 'Cache hit');

    check(!$storage->write($key, ''), 'Reject empty content');

    check(
        !$storage->write($key, str_repeat('x', 1025)),
        'Reject oversized content'
    );

    check(
        $storage->read($key) === $html,
        'Preserve existing entry after rejected write'
    );

    $lock = $storage->acquireLock($key);

    check(is_resource($lock), 'Acquire exclusive lock');

    $secondLock = $storage->acquireLock($key);

    check($secondLock === null, 'Reject concurrent lock');

    $storage->releaseLock($lock);
    $lock = null;

    $lock = $storage->acquireLock($key);

    check(is_resource($lock), 'Reacquire released lock');

    $storage->releaseLock($lock);
    $lock = null;

    check(
        touch($directory . '/' . $key . '.json', time() - 301),
        'Simulate expiration'
    );

    check($storage->read($key) === null, 'Expired cache miss');

    check($storage->delete($key), 'Delete cache entry');

    check($storage->read($key) === null, 'Deleted cache miss');

    $invalidKeyRejected = false;

    try {
        $storage->read('../invalid');
    } catch (InvalidArgumentException) {
        $invalidKeyRejected = true;
    }

    check($invalidKeyRejected, 'Reject invalid cache key');

    echo PHP_EOL . 'All storage tests passed.' . PHP_EOL;
} finally {
    $storage->releaseLock($lock);
    $storage->releaseLock($secondLock);

    foreach (glob($directory . '/*') ?: [] as $file) {
        unlink($file);
    }

    rmdir($directory);
}
