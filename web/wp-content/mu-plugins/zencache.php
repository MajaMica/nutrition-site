<?php

declare(strict_types=1);

namespace ZenCache;

if (!defined('ABSPATH')) {
    exit;
}

function invalidateCache(): void
{
    try {
        $engine = dirname(__DIR__) . '/zencache';
        $configPath = $engine . '/config.php';
        $invalidationPath = $engine . '/Invalidation.php';

        if (!is_file($configPath) || !is_readable($configPath)) {
            throw new \RuntimeException('Configuration unavailable');
        }

        $config = require $configPath;

        if (!$config['enabled']) {
            return;
        }

        if (!is_file($invalidationPath) || !is_readable($invalidationPath)) {
            throw new \RuntimeException('Invalidation dependency unavailable');
        }

        require_once $invalidationPath;

        $invalidation = new Invalidation(
            $config['storage']
        );

        if (!$invalidation->invalidate()) {
            throw new \RuntimeException('Invalidation failed');
        }
    } catch (\Throwable $exception) {
        error_log(
            'ZenCache invalidation failed: ' . $exception->getMessage()
        );
    }
}

$hooks = [
    'save_post',
    'deleted_post',
    'wp_update_nav_menu',
    'set_object_terms',
    'edited_term',
    'deleted_term',
    'switch_theme',
    'customize_save_after',
];

foreach ($hooks as $hook) {
    add_action(
        $hook,
        __NAMESPACE__ . '\\invalidateCache',
        100,
        0
    );
}