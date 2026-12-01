<?php

declare(strict_types=1);

namespace ZenCache;

if (!defined('ABSPATH')) {
    exit;
}

require_once dirname(__DIR__) . '/zencache/Invalidation.php';

function invalidateCache(): void
{
    try {
        $config = require dirname(__DIR__) . '/zencache/config.php';

        if (!$config['enabled']) {
            return;
        }

        $invalidation = new Invalidation(
            $config['storage']
        );

        if (!$invalidation->invalidate()) {
            error_log('ZenCache: Invalidation failed');
        }
    } catch (\Throwable $exception) {
        error_log(
            'ZenCache: ' . $exception->getMessage()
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