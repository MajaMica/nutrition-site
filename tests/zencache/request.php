<?php

declare(strict_types=1);

use ZenCache\Request;

require_once __DIR__ . '/../../web/wp-content/zencache/Request.php';

$config = require __DIR__ . '/../../web/wp-content/zencache/config.php';

$config['enabled'] = true;

$server = [
    'REQUEST_METHOD' => 'GET',
    'HTTP_HOST' => 'nutrition-site.ddev.site',
    'REQUEST_URI' => '/',
    'QUERY_STRING' => '',
    'HTTPS' => 'on',
    'HTTP_COOKIE' => 'pll_language=en',
];

$cookies = [
    'pll_language' => 'en',
];

$passed = 0;
$failed = 0;

function check(
    string $name,
    bool $condition
): void {
    global $passed, $failed;

    if ($condition) {
        $passed++;
        echo "PASS: {$name}\n";
    } else {
        $failed++;
        echo "FAIL: {$name}\n";
    }
}

function cacheable(
    array $config,
    array $server,
    array $cookies
): bool {
    return (new Request(
        $config,
        $server,
        $cookies
    ))->isCacheable();
}

check(
    'Valid anonymous HTTPS request',
    cacheable($config, $server, $cookies)
);

check(
    'Reject disabled engine',
    !cacheable(
        array_replace($config, ['enabled' => false]),
        $server,
        $cookies
    )
);

foreach (['POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'] as $method) {
    check(
        "Reject {$method} request",
        !cacheable(
            $config,
            array_replace($server, [
                'REQUEST_METHOD' => $method,
            ]),
            $cookies
        )
    );
}

foreach (['off', '', '0'] as $https) {
    check(
        "Reject HTTPS value: '{$https}'",
        !cacheable(
            $config,
            array_replace($server, ['HTTPS' => $https]),
            $cookies
        )
    );
}

check(
    'Reject missing HTTPS',
    !cacheable(
        $config,
        array_diff_key($server, ['HTTPS' => true]),
        $cookies
    )
);

check(
    'Reject untrusted forwarded protocol',
    !cacheable(
        $config,
        array_replace($server, [
            'HTTPS' => 'off',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]),
        $cookies
    )
);

check(
    'Accept HTTPS numeric flag',
    cacheable(
        $config,
        array_replace($server, ['HTTPS' => '1']),
        $cookies
    )
);

check(
    'Reject unknown host',
    !cacheable(
        $config,
        array_replace($server, [
            'HTTP_HOST' => 'example.com',
        ]),
        $cookies
    )
);

check(
    'Accept case insensitive host',
    cacheable(
        $config,
        array_replace($server, [
            'HTTP_HOST' => 'NUTRITION-SITE.DDEV.SITE',
        ]),
        $cookies
    )
);

foreach ([
    '/wp-admin/',
    '/wp-login.php',
    '/wp-json/',
    '/cart/',
    '/checkout/',
    '/my-account/',
    '/ru/',
    '/?preview=true',
] as $path) {
    check(
        "Reject path: {$path}",
        !cacheable(
            $config,
            array_replace($server, [
                'REQUEST_URI' => $path,
            ]),
            $cookies
        )
    );
}

check(
    'Reject query string',
    !cacheable(
        $config,
        array_replace($server, [
            'QUERY_STRING' => 'preview=true',
        ]),
        $cookies
    )
);

check(
    'Reject AJAX request',
    !cacheable(
        $config,
        array_replace($server, [
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]),
        $cookies
    )
);

foreach ([
    'HTTP_AUTHORIZATION',
    'REDIRECT_HTTP_AUTHORIZATION',
    'PHP_AUTH_USER',
    'PHP_AUTH_PW',
    'HTTP_RANGE',
    'HTTP_IF_RANGE',
    'HTTP_IF_NONE_MATCH',
    'HTTP_IF_MODIFIED_SINCE',
    'HTTP_IF_MATCH',
    'HTTP_IF_UNMODIFIED_SINCE',
] as $header) {
    check(
        "Reject header: {$header}",
        !cacheable(
            $config,
            array_replace($server, [
                $header => 'test',
            ]),
            $cookies
        )
    );
}

check(
    'Accept empty server authorization header',
    cacheable(
        $config,
        array_replace($server, [
            'HTTP_AUTHORIZATION' => '',
        ]),
        $cookies
    )
);

foreach (['0', 'Bearer test', 'Basic test', ' '] as $authorization) {
    check(
        "Reject authorization value: '{$authorization}'",
        !cacheable(
            $config,
            array_replace($server, [
                'HTTP_AUTHORIZATION' => $authorization,
            ]),
            $cookies
        )
    );
}

check(
    'Reject missing language cookie',
    !cacheable($config, $server, [])
);

check(
    'Reject unsupported language',
    !cacheable(
        $config,
        $server,
        ['pll_language' => 'ru']
    )
);

check(
    'Reject malformed language cookie',
    !cacheable(
        $config,
        $server,
        ['pll_language' => ['en']]
    )
);

foreach ([
    'wordpress_logged_in_test',
    'wordpress_sec_test',
    'wp_woocommerce_session_test',
    'woocommerce_items_in_cart',
    'woocommerce_cart_hash',
    'PHPSESSID',
    'unknown_cookie',
] as $cookie) {
    check(
        "Reject cookie: {$cookie}",
        !cacheable(
            $config,
            $server,
            array_replace($cookies, [
                $cookie => 'test',
            ])
        )
    );
}
foreach ([
    '',
    'pll_language=ru',
    'pll_language=en; pll_language=ru',
    'pll_language=en; pll_language=en',
    'pll_language=en; PHPSESSID=test',
    'pll.language=en',
    'pll_language=%65n',
    'pll_language[]=en',
] as $rawCookie) {
    check(
        "Reject raw cookie: '{$rawCookie}'",
        !cacheable(
            $config,
            array_replace($server, [
                'HTTP_COOKIE' => $rawCookie,
            ]),
            $cookies
        )
    );
}

check(
    'Reject missing raw cookie header',
    !cacheable(
        $config,
        array_diff_key($server, [
            'HTTP_COOKIE' => true,
        ]),
        $cookies
    )
);
echo "\nPassed: {$passed}\n";
echo "Failed: {$failed}\n";

exit($failed > 0 ? 1 : 0);