<?php

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

try {
    require_once __DIR__ . '/zencache/bootstrap.php';
} catch (\Throwable $exception) {
    error_log('ZenCache initialization failed: ' . $exception->getMessage());

    if (!headers_sent()) {
        header('X-ZenCache: BYPASS');
    }
}