<?php

// Entrypoint serverless da Vercel: redireciona caches e storage graváveis para /tmp.
foreach ([
    '/tmp/bootstrap',
    '/tmp/views',
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

foreach ([
    'APP_SERVICES_CACHE' => '/tmp/bootstrap/services.php',
    'APP_PACKAGES_CACHE' => '/tmp/bootstrap/packages.php',
    'APP_CONFIG_CACHE' => '/tmp/bootstrap/config.php',
    'APP_ROUTES_CACHE' => '/tmp/bootstrap/routes-v7.php',
    'APP_EVENTS_CACHE' => '/tmp/bootstrap/events.php',
] as $key => $val) {
    putenv("{$key}={$val}");
    $_ENV[$key] = $val;
    $_SERVER[$key] = $val;
}

require __DIR__ . '/../public/index.php';
